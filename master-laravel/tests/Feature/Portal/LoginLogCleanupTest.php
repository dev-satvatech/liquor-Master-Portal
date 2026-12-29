<?php

namespace Tests\Feature\Portal;

use App\Enums\LoginResult;
use App\Enums\PortalRole;
use App\Models\LoginLog;
use App\Models\User;
use App\Support\LoginLogCleanup;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginLogCleanupTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/portal/settings/sign-in-cleanup';

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_the_settings_are_saved_and_shown(PortalRole $role): void
    {
        $this->signIn($role);
        $this->get('/portal/settings')->assertOk()->assertSee('Automatic log cleanup')->assertSee('Automatic cleanup is off.')->assertSee('value="90"', false);

        $summary = 'Automatic cleanup is on. Sign-in logs older than 30 days are deleted.';
        $this->putJson(self::URL, ['cleanup_enabled' => '1', 'cleanup_days' => '30'])->assertOk()
            ->assertExactJson(['message' => 'The cleanup settings were saved.', 'summary' => $summary]);
        $this->get('/portal/settings')->assertSee($summary)->assertSee('value="30"', false);

        $this->put(self::URL, ['cleanup_enabled' => '0', 'cleanup_days' => '30'])->assertRedirect('/portal/settings');
        $this->assertSame(['enabled' => false, 'days' => 30], app(LoginLogCleanup::class)->settings());
    }

    public function test_guests_and_staff_cannot_change_it(): void
    {
        $data = ['cleanup_enabled' => '1', 'cleanup_days' => '1'];

        $this->put(self::URL, $data)->assertRedirect('/portal/login');
        $this->signIn(PortalRole::Staff);
        $this->put(self::URL, $data)->assertForbidden();

        $this->assertDatabaseCount('options', 0);
    }

    #[TestWith(['1', ''])]
    #[TestWith(['1', '0'])]
    #[TestWith(['1', '-5'])]
    #[TestWith(['1', '3651'])]
    #[TestWith(['maybe', '30'])]
    public function test_wrong_values_change_nothing(string $enabled, string $days): void
    {
        $this->signIn();

        $this->putJson(self::URL, ['cleanup_enabled' => $enabled, 'cleanup_days' => $days])->assertUnprocessable();

        $this->assertDatabaseCount('options', 0);
    }

    public function test_the_daily_cleanup_deletes_only_logs_older_than_the_saved_days(): void
    {
        $this->freezeSecond();
        $this->log('old', now()->subDays(30)->subSecond());
        $this->log('edge', now()->subDays(30));
        $this->log('new', now());
        app(LoginLogCleanup::class)->save(true, 30);

        $this->runDailyCleanup();

        $this->assertSame(['edge', 'new'], LoginLog::orderBy('id')->pluck('email')->all());
    }

    public function test_nothing_is_deleted_while_the_cleanup_is_off(): void
    {
        $this->log('old', now()->subYears(5));

        $this->runDailyCleanup();
        app(LoginLogCleanup::class)->save(false, 1);
        $this->runDailyCleanup();

        $this->assertDatabaseCount('login_logs', 1);
    }

    /**
     * Runs the command as routes/console.php schedules it, at midnight UTC.
     */
    private function runDailyCleanup(): void
    {
        $time = now();
        $this->travelTo(now()->startOfDay());
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains($event->command, 'model:prune'));
        $this->assertTrue($event->isDue($this->app));
        $this->travelTo($time);

        $this->assertStringContainsString('LoginLog', $event->command);
        $this->artisan('model:prune', ['--model' => [LoginLog::class]])->assertSuccessful();
    }

    private function log(string $email, Carbon $at): void
    {
        LoginLog::forceCreate(['email' => $email, 'result' => LoginResult::cases()[0], 'created_at' => $at]);
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
    }
}
