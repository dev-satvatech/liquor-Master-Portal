<?php

namespace Tests\Feature;

use App\Enums\PortalRole;
use App\Enums\ProductStatus;
use App\Models\Option;
use App\Models\ProductFamily;
use App\Models\User;
use App\Support\ServerCheck;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ServerCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://portal.example.com',
            'app.debug' => false,
            'session.secure' => true,
            'portal.hsts_seconds' => 31536000,
            'mail.default' => 'smtp',
        ]);

        $this->seed(RoleSeeder::class);
        User::factory()->create()->assignRole(PortalRole::SuperAdmin);
        Option::store([ServerCheck::SCHEDULER_LAST_RUN => now()->utc()->toDateTimeString()]);

        // Last, because seeders ask for confirmation in production.
        app()->detectEnvironment(fn (): string => 'production');
    }

    public function test_a_good_server_has_no_problems_in_its_settings_database_and_website(): void
    {
        $this->fakeWebsite();
        $levels = $this->levels();

        // These depend on the computer that runs the tests.
        unset($levels['Images can be opened'], $levels['Other users of the server cannot read .env'], $levels['Configuration saved for speed'], $levels['Folders can be written'], $levels['Images can be resized']);

        $this->assertSame([ServerCheck::OK], array_values(array_unique($levels)), json_encode($levels));
    }

    #[TestWith(['app.debug', true, 'Error details hidden', ServerCheck::PROBLEM])]
    #[TestWith(['app.url', 'http://portal.example.com', 'Address uses HTTPS', ServerCheck::PROBLEM])]
    #[TestWith(['session.secure', null, 'Sign-in cookie only over HTTPS', ServerCheck::WARNING])]
    #[TestWith(['portal.hsts_seconds', 0, 'Browsers told to use only HTTPS', ServerCheck::WARNING])]
    #[TestWith(['mail.default', 'log', 'Email is sent', ServerCheck::WARNING])]
    #[TestWith(['portal.images.originals_disk', 'public', 'Original photos are private', ServerCheck::PROBLEM])]
    public function test_settings_that_are_not_ready_are_named(string $key, mixed $value, string $name, string $level): void
    {
        $this->fakeWebsite();
        config([$key => $value]);

        $this->assertSame($level, $this->levels()[$name]);
    }

    public function test_sample_data_is_named(): void
    {
        $this->fakeWebsite();
        User::factory()->create(['email' => 'admin@example.com']);
        ProductFamily::factory()->create(['product_family_slug' => 'test-ipa', 'product_family_status' => ProductStatus::Published]);
        $levels = $this->levels();

        $this->assertSame(ServerCheck::PROBLEM, $levels['No sample users']);
        $this->assertSame(ServerCheck::WARNING, $levels['No sample products']);
    }

    public function test_a_missing_super_admin_and_a_stopped_scheduler_are_named(): void
    {
        $this->fakeWebsite();
        User::query()->update(['is_active' => false]);
        $this->travel(6)->minutes();
        $levels = $this->levels();

        $this->assertSame(ServerCheck::PROBLEM, $levels['Active Super Admin']);
        $this->assertSame(ServerCheck::PROBLEM, $levels['Scheduled tasks run']);
    }

    public function test_a_missing_migration_is_named(): void
    {
        $this->fakeWebsite();
        DB::table('migrations')->orderByDesc('id')->limit(1)->delete();

        $this->assertSame(ServerCheck::PROBLEM, $this->levels()['Database is up to date']);
    }

    public function test_files_that_everyone_can_open_are_named_without_their_content(): void
    {
        Http::fake(fn (Request $request) => match (true) {
            str_ends_with($request->url(), '/up') => Http::response('up'),
            str_ends_with($request->url(), '/'.basename(base_path()).'/.env') => Http::response("APP_KEY=base64:secret\n"),
            default => Http::response('', 404),
        });

        $this->artisan('portal:check-server')
            ->expectsOutputToContain('https://portal.example.com/'.basename(base_path()).'/.env')
            ->doesntExpectOutputToContain('base64:secret')
            ->assertFailed();
        $this->assertSame(ServerCheck::PROBLEM, $this->levels()['Private files are closed']);
    }

    public function test_a_server_that_cannot_open_itself_gets_a_warning(): void
    {
        Http::fake(fn () => Http::failedConnection());

        $this->assertSame(ServerCheck::WARNING, $this->levels()['Website opens']);
    }

    public function test_the_scheduler_saves_when_it_ran(): void
    {
        Option::store([ServerCheck::SCHEDULER_LAST_RUN => '2020-01-01 00:00:00']);
        $event = collect(app(Schedule::class)->events())->sole(fn ($event): bool => $event->description === 'portal:scheduler-last-run');

        $this->assertSame('* * * * *', $event->expression);
        $event->run(app());
        $this->assertStringStartsWith(now()->utc()->toDateString(), Option::values([ServerCheck::SCHEDULER_LAST_RUN])[ServerCheck::SCHEDULER_LAST_RUN]);
    }

    private function fakeWebsite(): void
    {
        Http::fake(fn (Request $request) => match (true) {
            str_starts_with($request->url(), 'http://') => Http::response('', 301, ['Location' => 'https://portal.example.com/']),
            str_ends_with($request->url(), '/up') => Http::response('up'),
            default => Http::response('', 404),
        });
    }

    /**
     * @return array<string, string> name => level
     */
    private function levels(): array
    {
        return array_column(app(ServerCheck::class)->run(), 'level', 'name');
    }
}
