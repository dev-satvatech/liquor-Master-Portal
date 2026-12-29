<?php

namespace Tests\Feature\Portal;

use App\Enums\LoginResult;
use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\LoginLog;
use App\Models\ProductFamily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Live search, filters and suggestions, which every list handles in the same way. Used by public/js/live-list.js.
 */
class LiveListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, bool}> address, and whether Staff may see it
     */
    public static function lists(): array
    {
        return [
            'departments' => ['/portal/departments', true],
            'categories' => ['/portal/categories', true],
            'brands' => ['/portal/brands', true],
            'products' => ['/portal/products', true],
            'client websites' => ['/portal/api-clients', false],
            'API keys' => ['/portal/api-keys', false],
            'request log' => ['/portal/api-logs', false],
            'users' => ['/portal/users', false],
            'sign-ins' => ['/portal/users/sign-ins', false],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function addresses(): array
    {
        return array_map(fn (array $list): array => [$list[0]], self::lists());
    }

    #[DataProvider('lists')]
    public function test_rows_and_suggestions_need_the_same_access_as_the_page(string $url, bool $staff): void
    {
        $addresses = [$url, "{$url}?q=a", "{$url}/suggestions?q=a"];

        foreach ($addresses as $address) {
            $this->getJson($address)->assertUnauthorized();
        }

        $this->signIn(PortalRole::Staff);

        foreach ($addresses as $address) {
            $this->getJson($address)->assertStatus($staff ? 200 : 403);
        }
    }

    #[DataProvider('addresses')]
    public function test_the_script_gets_only_the_rows_and_a_visit_gets_the_page(string $url): void
    {
        $this->signIn();

        $this->get($url)->assertOk()
            ->assertSee('data-live-list', false)->assertSee('data-list-results', false)
            ->assertSee('data-suggestions="'.url("{$url}/suggestions").'"', false)
            ->assertSee('js/live-list.js', false)->assertSee('js/vendor/jquery', false);

        $response = $this->getJson("{$url}?q=no-such-record")->assertOk()->assertJsonStructure(['html']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('Change the search or filters.', $response->json('html'));
        $this->assertStringContainsString('data-list-clear', $response->json('html'));
        $this->assertStringNotContainsString('<form class="filters"', $response->json('html'));
        $this->assertStringNotContainsString('<html', $response->json('html'));
    }

    #[DataProvider('addresses')]
    public function test_values_that_are_not_valid_give_an_error_to_the_script_and_are_ignored_on_a_visit(string $url): void
    {
        $this->signIn();
        $filter = ['/portal/api-logs' => 'result', '/portal/users/sign-ins' => 'result'][$url] ?? 'status';
        $invalid = [
            'q' => 'q[]=a', $filter => "{$filter}=wrong", 'page' => 'page=x', 'per_page' => 'per_page=501',
            'per_page_custom' => 'per_page=custom&per_page_custom=0',
        ];

        foreach ($invalid as $field => $query) {
            $this->getJson("{$url}?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->get("{$url}?{$query}")->assertOk();
        }

        $this->getJson("{$url}?q=".str_repeat('a', 501))->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson("{$url}/suggestions?q[]=a")->assertUnprocessable();
        $this->getJson("{$url}?q=&{$filter}=&page=&per_page=10")->assertOk();
    }

    public function test_pages_keep_search_filters_and_rows_per_page(): void
    {
        $this->signIn();
        Brand::factory()->count(12)->sequence(fn ($sequence): array => ['brand_name' => sprintf('Oak %02d', $sequence->index + 1)])->create();
        Brand::factory()->create(['brand_name' => 'Oak inactive', 'brand_is_active' => false]);
        Brand::factory()->create(['brand_name' => 'Pine']);

        $html = $this->rows('/portal/brands?q=oak&status=active&per_page=custom&per_page_custom=5');
        $this->assertStringContainsString('Showing 1–5 of 12', $html);
        $this->assertMatchesRegularExpression('/href="[^"]*\?q=oak&amp;status=active&amp;[^"]*page=2"/', $html);
        $this->assertStringContainsString('<input type="hidden" name="q" value="oak">', $html);

        $html = $this->rows('/portal/brands?q=oak&status=active&page=3');
        $this->assertStringContainsString('Showing 11–12 of 12', $html);
        $this->assertStringContainsString('Oak 12', $html);

        // Rows can be deleted while someone looks at the last page.
        $this->assertStringContainsString('href="'.url('/portal/brands').'?q=oak&amp;status=active"', $this->rows('/portal/brands?q=oak&status=active&page=4'));
    }

    public function test_only_what_the_rows_need_is_loaded(): void
    {
        $this->signIn();
        ProductFamily::factory()->count(3)->create();
        ApiClient::factory()->create();

        $this->assertStringContainsString('from "brands" order by', $this->queries('/portal/products'));
        $this->assertStringNotContainsString('from "brands" order by', $this->queries('/portal/products', true));
        $this->assertStringNotContainsString('from "api_clients"', $this->queries('/portal/api-logs', true));
        $this->assertStringNotContainsString('count(*)', $this->queries('/portal/api-logs/suggestions?q=a', true));
    }

    public function test_suggestions_start_with_names_that_begin_with_the_text_and_follow_the_filters(): void
    {
        $this->signIn();

        foreach (['Old Oak' => true, 'Oak <b>' => true, 'Oak Zero' => false, 'Pine' => true] as $name => $active) {
            Brand::factory()->create(['brand_name' => $name, 'brand_slug' => str($name)->slug(), 'brand_is_active' => $active]);
        }

        $this->assertSuggestions(['Oak <b>', 'Oak Zero', 'Old Oak'], '/portal/brands', ['q' => ' OAK ']);
        $this->assertSuggestions(['Oak <b>', 'Old Oak'], '/portal/brands', ['q' => 'oak', 'status' => 'active']);
        $this->assertSuggestions([], '/portal/brands', ['q' => '']);
        Brand::factory()->create(['brand_name' => 'Ash', 'brand_slug' => 'oak-ash']);
        $this->assertSuggestions(['Oak <b>', 'Oak Zero', 'Old Oak', 'Ash'], '/portal/brands', ['q' => 'oak']);
        $this->getJson('/portal/brands/suggestions?q=zero')->assertExactJson(['suggestions' => [['text' => 'Oak Zero', 'detail' => 'oak-zero']]]);

        Brand::factory()->count(10)->create(['brand_short_description' => 'x'])->each(fn (Brand $brand) => $brand->update(['brand_name' => "Elm {$brand->brand_id}"]));
        $this->assertCount(8, $this->getJson('/portal/brands/suggestions?q=elm')->json('suggestions'));
    }

    public function test_suggestions_of_the_other_lists(): void
    {
        $user = $this->signIn();
        $user->update(['name' => 'Sam Admin', 'email' => 'sam@example.com']);
        $department = Department::factory()->create(['department_name' => 'Spirits', 'department_slug' => 'spirits']);
        $category = Category::factory()->for($department)->create(['category_name' => 'Bourbon']);
        $brand = Brand::factory()->create(['brand_name' => 'Test Brand']);
        ProductFamily::factory()->create([
            'product_family_name' => 'Test Bourbon', 'department_id' => $department->department_id,
            'category_id' => $category->category_id, 'brand_id' => $brand->brand_id,
        ]);
        ApiClient::factory()->create(['name' => 'Corner Store', 'website_url' => 'https://corner.example/shop']);

        foreach (['sam@example.com', 'sam@example.com', 'other@example.com'] as $email) {
            LoginLog::create(['email' => $email, 'result' => LoginResult::Failed]);
        }

        foreach ([
            '/portal/departments/suggestions?q=spir' => ['Spirits', 'spirits'],
            '/portal/categories/suggestions?q=bour' => ['Bourbon', 'Spirits'],
            '/portal/products/suggestions?q=bour' => ['Test Bourbon', 'Test Brand'],
            '/portal/api-clients/suggestions?q=corner' => ['Corner Store', 'corner.example'],
            '/portal/users/suggestions?q=sam' => ['Sam Admin', 'sam@example.com'],
            '/portal/users/sign-ins/suggestions?q=sam' => ['sam@example.com', null],
        ] as $url => [$text, $detail]) {
            $this->getJson($url)->assertOk()->assertExactJson(['suggestions' => [['text' => $text, 'detail' => $detail]]]);
        }
    }

    public function test_request_log_suggestions_are_the_newest_matching_values_once(): void
    {
        $this->signIn();
        $this->log(['address' => '/api/v1/old-brands']);
        $this->log(['id' => 6000, 'address' => '/api/v1/brands', 'key_start' => 'lmp_brand', 'ip_address' => '203.0.113.9']);
        $this->log(['id' => 6001, 'address' => '/api/v1/brands', 'status' => 404]);
        $this->log(['id' => 6002, 'address' => '/api/v1/products', 'ip_address' => '203.0.113.9']);

        $this->assertSuggestions(['/api/v1/brands', 'lmp_brand'], '/portal/api-logs', ['q' => 'brand']);
        $this->assertSuggestions(['/api/v1/brands'], '/portal/api-logs', ['q' => 'brand', 'result' => 'not_found']);
        $this->assertSuggestions(['203.0.113.9'], '/portal/api-logs', ['q' => '203.0']);
    }

    public function test_request_log_dates_are_checked(): void
    {
        $this->signIn();

        $this->getJson('/portal/api-logs?from=2026-02-31')->assertJsonValidationErrors(['from' => 'Enter a complete start date.']);
        $this->getJson('/portal/api-logs?from=2026-02-02&to=2026-02-01')->assertJsonValidationErrors('to');
        $this->getJson('/portal/api-logs?to=2026-02-01')->assertOk();
        $this->getJson('/portal/api-logs?from=2026-02-01&to=2026-02-01')->assertOk();
    }

    public function test_the_filters_for_products_logo_keys_and_sign_in(): void
    {
        $user = $this->signIn();
        $user->forceFill(['name' => 'Signed In', 'last_login_at' => now()])->save();
        User::factory()->portal()->create(['name' => 'Never Here', 'last_login_at' => null]);
        $department = Department::factory()->create(['department_name' => 'Used one']);
        $category = Category::factory()->for($department)->create(['category_name' => 'Used one']);
        $brand = Brand::factory()->create(['brand_name' => 'Used one']);
        ProductFamily::factory()->create(['department_id' => $department->department_id, 'category_id' => $category->category_id, 'brand_id' => $brand->brand_id]);
        Category::factory()->for($department)->create(['category_name' => 'Free one']);
        Department::factory()->create(['department_name' => 'Free one']);
        Brand::factory()->create(['brand_name' => 'Free one']);
        $brand->media()->create([
            'collection_name' => 'logo', 'name' => 'logo', 'file_name' => 'logo.png', 'disk' => 'public', 'size' => 1,
            'manipulations' => [], 'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => [],
        ]);
        [$with, $without] = [ApiClient::factory()->create(['name' => 'Used one']), ApiClient::factory()->create(['name' => 'Free one'])];
        foreach ([[$with, null], [$without, now()]] as $number => [$client, $cancelled]) {
            (new ApiKey)->forceFill(['api_client_id' => $client->id, 'key_start' => "lmp_{$number}", 'key_hash' => hash('sha256', (string) $number), 'cancelled_at' => $cancelled])->save();
        }

        foreach (['departments?products', 'categories?products', 'brands?products', 'brands?logo', 'api-clients?keys'] as $filter) {
            $this->assertShows('Used one', 'Free one', "/portal/{$filter}=yes");
            $this->assertShows('Free one', 'Used one', "/portal/{$filter}=no");
        }
        $this->assertShows('Signed In', 'Never Here', '/portal/users?signed_in=yes');
        $this->assertShows('Never Here', 'Signed In', '/portal/users?signed_in=no');
    }

    private function signIn(PortalRole $role = PortalRole::SuperAdmin): User
    {
        $this->actingAs($user = User::factory()->portal($role)->create());

        return $user;
    }

    private function rows(string $url): string
    {
        return $this->getJson($url)->assertOk()->json('html');
    }

    private function queries(string $url, bool $script = false): string
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ($script ? $this->getJson($url) : $this->get($url))->assertOk();

        return str_replace('`', '"', implode("\n", array_column(DB::getQueryLog(), 'query')));
    }

    private function assertShows(string $shown, string $hidden, string $url): void
    {
        $html = $this->rows($url);
        $this->assertStringContainsString("cell-strong\">{$shown}<", $html, $url);
        $this->assertStringNotContainsString("cell-strong\">{$hidden}<", $html, $url);
    }

    /**
     * @param  list<string>  $texts
     * @param  array<string, string>  $filters
     */
    private function assertSuggestions(array $texts, string $url, array $filters): void
    {
        $this->assertSame($texts, array_column($this->getJson("{$url}/suggestions?".http_build_query($filters))->assertOk()->json('suggestions'), 'text'));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function log(array $values): void
    {
        (new ApiRequestLog)->forceFill(['method' => 'GET', 'status' => 200, 'duration_ms' => 12, 'created_at' => now(), ...$values])->save();
    }
}
