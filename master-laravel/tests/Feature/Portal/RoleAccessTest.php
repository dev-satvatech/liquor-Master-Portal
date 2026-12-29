<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\ApiKeyService;
use App\Services\ImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Requests every portal route as every role. A new route fails here until it is in this list,
 * so nobody can forget to decide who may use it.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Without signing in. The preview only works with APP_ENV=local. */
    private const PUBLIC = ['login', 'login.store', 'password.request', 'password.email', 'password.reset', 'password.store', 'preview.components', 'preview.dashboard'];

    private const STAFF = [
        'logout', 'dashboard', 'profile.edit', 'profile.update', 'profile.password', 'search',
        'departments.index', 'departments.suggestions', 'categories.index', 'categories.suggestions', 'brands.index', 'brands.suggestions',
        'products.index', 'products.suggestions', 'products.show', 'products.images.index',
        'products.items.index', 'products.items.images.index', 'products.items.barcodes.index',
    ];

    /** Also everything that Staff can use. */
    private const ADMIN = [
        'departments.create', 'departments.store', 'departments.edit', 'departments.update', 'departments.move', 'departments.destroy',
        'categories.create', 'categories.store', 'categories.edit', 'categories.update', 'categories.move', 'categories.destroy',
        'brands.create', 'brands.store', 'brands.edit', 'brands.update', 'brands.destroy',
        'products.create', 'products.store', 'products.edit', 'products.update', 'products.destroy',
        'products.images.store', 'products.images.move', 'products.images.destroy',
        'products.items.create', 'products.items.store', 'products.items.edit', 'products.items.update', 'products.items.move', 'products.items.destroy',
        'products.items.images.store', 'products.items.images.move', 'products.items.images.destroy',
        'products.items.barcodes.store', 'products.items.barcodes.edit', 'products.items.barcodes.update', 'products.items.barcodes.destroy',
        'api-clients.index', 'api-clients.suggestions', 'api-clients.create', 'api-clients.store', 'api-clients.edit', 'api-clients.update',
        'api-clients.keys.store', 'api-clients.keys.update', 'api-clients.keys.limits', 'api-clients.keys.reveal', 'api-clients.keys.pause', 'api-clients.keys.resume', 'api-clients.keys.cancel',
        'api-keys.index', 'api-keys.suggestions', 'api-logs.index', 'api-logs.suggestions',
        'settings.edit', 'settings.update', 'settings.timezone.update', 'settings.api-limits.update', 'settings.login-log-cleanup.update', 'settings.cache.clear',
    ];

    /** Also everything that Admin can use. */
    private const SUPER_ADMIN = [
        'api-clients.destroy', 'api-clients.keys.destroy', 'settings.login-logs.flush',
        'users.index', 'users.suggestions', 'users.create', 'users.store', 'users.edit', 'users.update',
        'users.sign-ins', 'users.sign-ins.suggestions',
    ];

    public function test_every_portal_route_is_in_the_list(): void
    {
        $listed = [...self::PUBLIC, ...self::STAFF, ...self::ADMIN, ...self::SUPER_ADMIN];

        $this->assertSame($listed, array_unique($listed));
        $this->assertEqualsCanonicalizing($listed, array_keys($this->routes()));

        foreach (Router::getRoutes() as $route) {
            $this->assertSame(str_starts_with($route->uri(), 'portal'), str_starts_with((string) $route->getName(), 'portal.'), $route->uri());
        }
    }

    #[TestWith([null, []])]
    #[TestWith([PortalRole::Staff, self::STAFF])]
    #[TestWith([PortalRole::Admin, [...self::STAFF, ...self::ADMIN]])]
    #[TestWith([PortalRole::SuperAdmin, [...self::STAFF, ...self::ADMIN, ...self::SUPER_ADMIN]])]
    public function test_a_role_can_use_only_its_own_routes(?PortalRole $role, array $allowed): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $user = $role ? User::factory()->portal($role)->create() : null;
        $records = $this->records();

        foreach ($this->routes() as $name => $route) {
            if (in_array($name, self::PUBLIC, true)) {
                continue;
            }

            // Whatever an allowed request changes is undone for the next one.
            DB::beginTransaction();
            $user ? $this->actingAs($user->fresh()) : $this->app['auth']->guard()->logout();
            $parameters = array_intersect_key($records, array_flip($route->parameterNames()));
            if (str_starts_with($name, 'products.items.images.') && isset($parameters['image'])) {
                $parameters['image'] = $records['itemImage'];
            }
            $response = $this->call($route->methods()[0], route("portal.{$name}", $parameters))->baseResponse;
            DB::rollBack();

            if ($user === null) {
                $this->assertTrue($response->isRedirect(route('portal.login')), "{$name} is open without signing in.");
            } elseif (in_array($name, $allowed, true)) {
                // Without form values most changes are refused by validation, but not with 403.
                $this->assertContains($response->getStatusCode(), [200, 302], "{$role->value} cannot use {$name}.");
            } else {
                $this->assertSame(403, $response->getStatusCode(), "{$role->value} can use {$name}.");
            }
        }
    }

    /**
     * One record for every parameter in the addresses.
     *
     * @return array<string, mixed>
     */
    private function records(): array
    {
        $family = ProductFamily::factory()->create();
        $item = ProductItem::factory()->for($family, 'family')->create();
        $client = ApiClient::factory()->create();
        app(ApiKeyService::class)->create($client);

        return [
            'department' => Department::factory()->create()->getKey(),
            'category' => Category::factory()->create()->getKey(),
            'brand' => Brand::factory()->create()->getKey(),
            'family' => $family->getKey(),
            'item' => $item->getKey(),
            'barcode' => ProductBarcode::factory()->for($item, 'item')->create()->getKey(),
            'image' => app(ImageService::class)->add($family, UploadedFile::fake()->image('a.jpg'), 'images', 'a')->id,
            'itemImage' => app(ImageService::class)->add($item, UploadedFile::fake()->image('b.jpg'), 'images', 'b')->id,
            'client' => $client->id,
            'key' => ApiKey::sole()->id,
            'user' => User::factory()->portal()->create()->id,
        ];
    }

    /**
     * @return array<string, Route>
     */
    private function routes(): array
    {
        return collect(Router::getRoutes()->getRoutesByName())
            ->filter(fn (Route $route, string $name): bool => str_starts_with($name, 'portal.'))
            ->mapWithKeys(fn (Route $route, string $name): array => [substr($name, 7) => $route])
            ->all();
    }
}
