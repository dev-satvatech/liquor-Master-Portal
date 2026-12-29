<?php

namespace Tests\Feature\Portal;

use App\Enums\CleanupFrequency;
use App\Enums\LoginResult;
use App\Enums\PortalRole;
use App\Models\LoginLog;
use App\Models\User;
use App\Support\LoginLogCleanup;
use App\Support\PortalTimezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginLogCleanupTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/portal/settings/sign-in-cleanup';

    private const VALID = ['cleanup_enabled' => '1', 'cleanup_frequency' => 'monthly', 'cleanup_time' => '03:30', 'cleanup_days' => '30'];

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_the_settings_are_saved_and_shown(PortalRole $role): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $this->signIn($role);
        $this->log('a@example.com', now());
        $this->get('/portal/settings')->assertOk()->assertSee('Automatic log cleanup')->assertSee('365 days')
            ->assertSee('value="03:30"', false)->assertSee('<option value="monthly" selected>', false)
            ->assertSeeInOrder(['Next cleanup', 'Off', 'Last cleanup', 'Not yet', 'Logs now', '1']);

        $this->putJson(self::URL, self::VALID)->assertOk()->assertExactJson(['message' => 'The cleanup settings were saved.', 'texts' => [
            'cleanup-days' => '30 days', 'cleanup-next' => 'Jan 1, 2027 3:30 AM CST', 'cleanup-last' => 'Not yet', 'cleanup-count' => '1',
        ]]);
        $this->get('/portal/settings')->assertSee('Jan 1, 2027 3:30 AM CST')->assertSee('value="30"', false);

        $this->put(self::URL, ['cleanup_enabled' => '0'] + self::VALID)->assertRedirect('/portal/settings');
        $this->assertNull(app(LoginLogCleanup::class)->next());
    }

    public function test_guests_and_staff_cannot_change_it(): void
    {
        $this->put(self::URL, self::VALID)->assertRedirect('/portal/login');
        $this->signIn(PortalRole::Staff);
        $this->put(self::URL, self::VALID)->assertForbidden();

        $this->assertDatabaseCount('options', 0);
    }

    #[TestWith(['cleanup_days', ''])]
    #[TestWith(['cleanup_days', '0'])]
    #[TestWith(['cleanup_days', '3651'])]
    #[TestWith(['cleanup_enabled', 'maybe'])]
    #[TestWith(['cleanup_frequency', 'hourly'])]
    #[TestWith(['cleanup_time', '25:00'])]
    #[TestWith(['cleanup_time', ''])]
    public function test_wrong_values_change_nothing(string $field, string $value): void
    {
        $this->signIn();

        $this->putJson(self::URL, [$field => $value] + self::VALID)->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('options', 0);
    }

    // The offset of Chicago is -6 hours in winter and -5 in summer. It changes on March 8 and November 1, 2026.
    #[TestWith([CleanupFrequency::Daily, '2026-12-29 09:29:59', '2026-12-29 09:30:00'])]
    #[TestWith([CleanupFrequency::Daily, '2026-12-29 09:30:00', '2026-12-30 09:30:00'])]
    #[TestWith([CleanupFrequency::Daily, '2026-03-07 12:00:00', '2026-03-08 08:30:00'])]
    #[TestWith([CleanupFrequency::Weekly, '2026-12-29 12:00:00', '2027-01-04 09:30:00'])]
    #[TestWith([CleanupFrequency::Weekly, '2026-12-28 09:00:00', '2026-12-28 09:30:00'])]
    #[TestWith([CleanupFrequency::Monthly, '2026-12-29 12:00:00', '2027-01-01 09:30:00'])]
    #[TestWith([CleanupFrequency::Monthly, '2026-01-31 12:00:00', '2026-02-01 09:30:00'])]
    #[TestWith([CleanupFrequency::Monthly, '2027-01-01 05:59:00', '2027-01-01 09:30:00'])]
    #[TestWith([CleanupFrequency::Monthly, '2026-10-05 12:00:00', '2026-11-01 09:30:00'])]
    public function test_the_next_cleanup_follows_the_timezone(CleanupFrequency $frequency, string $after, string $next): void
    {
        $this->assertSame($next, $frequency->next(CarbonImmutable::parse($after, 'UTC'), '03:30', 'America/Chicago')->toDateTimeString());
    }

    public function test_the_cleanup_runs_once_at_the_planned_time_and_deletes_only_old_logs(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $this->cleanup()->save(true, CleanupFrequency::Monthly, '03:30', 30);
        $due = CarbonImmutable::parse('2027-01-01 09:30:00', 'UTC');
        $this->log('old', $due->subDays(30)->subSecond());
        $this->log('edge', $due->subDays(30));
        $this->log('new', $due);

        $this->travelTo($due->subSecond());
        $this->assertNull($this->cleanup()->runIfDue());

        $this->travelTo($due);
        $this->artisan('portal:clean-login-logs')->assertSuccessful();
        $this->assertSame(['edge', 'new'], LoginLog::orderBy('id')->pluck('email')->all());

        $texts = $this->cleanup()->texts();
        $this->assertSame('Jan 1, 2027 3:30 AM CST', $texts['cleanup-last']);
        $this->assertSame('Feb 1, 2027 3:30 AM CST', $texts['cleanup-next']);
        $this->travel(1)->minutes();
        $this->assertNull($this->cleanup()->runIfDue());
    }

    public function test_a_missed_cleanup_is_shown_and_runs_later(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $this->cleanup()->save(true, CleanupFrequency::Daily, '03:30', 30);
        $this->log('old', now()->subDays(60));

        $this->travel(3)->days();
        $this->assertStringStartsWith('Late.', $this->cleanup()->texts()['cleanup-next']);
        $this->assertSame(1, $this->cleanup()->runIfDue());
        $this->assertSame('Jan 2, 2027 3:30 AM CST', $this->cleanup()->texts()['cleanup-next']);
    }

    public function test_a_new_timezone_moves_the_next_cleanup(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        $this->cleanup()->save(true, CleanupFrequency::Monthly, '03:30', 30);
        $this->signIn();

        $this->putJson('/portal/settings/timezone', ['timezone' => 'America/New_York'])->assertOk()
            ->assertJsonPath('texts.cleanup-next', 'Jan 1, 2027 3:30 AM EST');
        $this->assertSame('2027-01-01 08:30:00', $this->cleanup()->next()->toDateTimeString());
    }

    public function test_nothing_is_deleted_while_the_cleanup_is_off(): void
    {
        $this->log('old', now()->subYears(5));
        $this->assertNull($this->cleanup()->runIfDue());

        $this->cleanup()->save(false, CleanupFrequency::Daily, '03:30', 1);
        $this->travel(3)->days();
        $this->assertNull($this->cleanup()->runIfDue());
        $this->artisan('model:prune', ['--model' => [LoginLog::class]])->assertSuccessful();

        $this->assertDatabaseCount('login_logs', 1);
    }

    public function test_a_cleanup_turned_on_in_the_config_starts_at_the_next_planned_time(): void
    {
        $this->travelTo('2026-12-29 12:00:00');
        config(['portal.login_log_cleanup.enabled' => true]);
        $this->log('old', now()->subYears(5));

        $this->assertNull($this->cleanup()->runIfDue());
        $this->travelTo('2027-01-01 09:30:00');
        $this->assertSame(1, $this->cleanup()->runIfDue());
    }

    public function test_the_server_checks_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())->sole(fn ($event): bool => str_contains((string) $event->command, 'portal:clean-login-logs'));

        $this->assertSame('* * * * *', $event->expression);
    }

    public function test_only_someone_who_can_see_the_logs_can_flush_them(): void
    {
        $this->log('new', now());
        $this->delete('/portal/settings/sign-in-logs')->assertRedirect('/portal/login');

        $this->signIn(PortalRole::Admin);
        $this->get('/portal/settings')->assertOk()->assertDontSee('Flush logs');
        $this->deleteJson('/portal/settings/sign-in-logs')->assertForbidden();
        $this->assertDatabaseCount('login_logs', 1);

        $this->signIn(PortalRole::SuperAdmin);
        $this->get('/portal/settings')->assertSee('Flush logs');
        $this->deleteJson('/portal/settings/sign-in-logs')->assertOk()
            ->assertJsonPath('message', 'All sign-in logs were deleted.')->assertJsonPath('texts.cleanup-count', '0');
        $this->assertDatabaseCount('login_logs', 0);
    }

    /**
     * A new one, as in a new request: the timezone is read once per request.
     */
    private function cleanup(): LoginLogCleanup
    {
        return new LoginLogCleanup(new PortalTimezone);
    }

    private function log(string $email, CarbonInterface $at): void
    {
        LoginLog::forceCreate(['email' => $email, 'result' => LoginResult::cases()[0], 'created_at' => $at]);
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
    }
}
