<?php

namespace Tests\Feature\Portal;

use App\Enums\ApiClientState;
use App\Enums\PortalRole;
use App\Models\ApiClient;
use App\Models\Option;
use App\Models\User;
use App\Services\ApiKeyService;
use App\Support\PortalDay;
use App\Support\PortalTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([PortalRole::Admin])]
    #[TestWith([PortalRole::SuperAdmin])]
    public function test_the_timezone_is_changed(PortalRole $role): void
    {
        $this->signIn($role);
        $this->travelTo('2026-01-15 18:00:00');
        $this->get('/portal/settings')->assertOk()
            ->assertSee('<option value="America/Chicago" selected>', false)
            ->assertSee('Jan 15, 2026 12:00 PM CST');

        $this->put('/portal/settings/timezone', ['timezone' => 'America/New_York'])->assertRedirect('/portal/settings');

        $this->assertSame('America/New_York', Option::values(['timezone'])['timezone']);
        $this->get('/portal/settings')
            ->assertSee('The timezone was saved.')
            ->assertSee('<option value="America/New_York" selected>', false)
            ->assertSee('Jan 15, 2026 1:00 PM EST');
        $this->assertNotSame(config('portal.timezone'), $this->timezoneOfNextRequest());
    }

    public function test_guests_and_staff_cannot_change_it(): void
    {
        $this->put('/portal/settings/timezone', ['timezone' => 'Asia/Tokyo'])->assertRedirect('/portal/login');
        $this->signIn(PortalRole::Staff);
        $this->put('/portal/settings/timezone', ['timezone' => 'Asia/Tokyo'])->assertForbidden();

        $this->assertDatabaseMissing('options', ['option_key' => 'timezone']);
    }

    public function test_a_wrong_timezone_changes_nothing(): void
    {
        $this->signIn();

        foreach ([null, '', 'Chicago', 'America/Nowhere', '-06:00', ['America/Chicago']] as $timezone) {
            $this->put('/portal/settings/timezone', ['timezone' => $timezone])->assertSessionHasErrors('timezone');
        }

        $this->assertDatabaseMissing('options', ['option_key' => 'timezone']);
    }

    public function test_the_config_counts_until_a_known_timezone_is_saved(): void
    {
        config(['portal.timezone' => 'America/Denver']);
        $this->assertSame('America/Denver', $this->timezoneOfNextRequest());

        Option::store(['timezone' => 'America/Nowhere']);
        $this->assertSame('America/Denver', $this->timezoneOfNextRequest());

        Option::store(['timezone' => 'Asia/Tokyo']);
        $this->assertSame('Asia/Tokyo', $this->timezoneOfNextRequest());
    }

    public function test_every_timezone_is_offered_once(): void
    {
        $offered = array_merge(...array_map(fn (array $group): array => array_keys($group['options']), array_values(PortalTimezone::options())));

        $this->assertEqualsCanonicalizing(timezone_identifiers_list(), $offered);
    }

    public function test_the_timezone_is_read_once_per_request(): void
    {
        $this->app->forgetScopedInstances();
        DB::enableQueryLog();

        for ($i = 0; $i < 3; $i++) {
            Blade::render('<x-backend::datetime :value="now()" />');
        }

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_the_access_of_websites_follows_the_saved_timezone_and_stored_dates_do_not_change(): void
    {
        $this->signIn();
        $this->travelTo('2026-06-21 04:30:00'); // 23:30 on June 20 in Chicago, 00:30 on June 21 in New York
        $client = ApiClient::factory()->create(['starts_on' => '2026-06-10', 'ends_on' => '2026-06-20']);
        $secret = app(ApiKeyService::class)->create($client);
        $stored = DB::table('api_clients')->get();
        $api = fn () => $this->withToken($secret)->get('/api/v1/brands');

        $api()->assertOk();
        $this->put('/portal/settings/timezone', ['timezone' => 'America/New_York']);

        $api()->assertForbidden()->assertJsonPath('error.code', 'access_expired');
        $this->assertSame(1, ApiClient::inState(ApiClientState::Expired)->count());
        $this->get('/portal/api-clients/create')->assertSee('value="2026-06-21"', false)->assertSee('America/New_York time');
        $this->assertEquals($stored, DB::table('api_clients')->get());
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('2026-06-21 04:30:00', now()->toDateTimeString());
    }

    #[TestWith(['2026-03-08 07:59:59', 'Mar 8, 2026 1:59:59 AM CST'])]
    #[TestWith(['2026-03-08 08:00:00', 'Mar 8, 2026 3:00:00 AM CDT'])]
    #[TestWith(['2026-11-01 06:59:59', 'Nov 1, 2026 1:59:59 AM CDT'])]
    #[TestWith(['2026-11-01 07:00:00', 'Nov 1, 2026 1:00:00 AM CST'])]
    public function test_dates_are_shown_right_around_daylight_saving_changes(string $utc, string $shown): void
    {
        $html = Blade::render('<x-backend::datetime :value="$value" seconds />', ['value' => Carbon::parse($utc, 'UTC')]);

        $this->assertStringContainsString(">{$shown}<", $html);
        $this->assertStringContainsString('datetime="'.str_replace(' ', 'T', $utc).'Z"', $html);
    }

    #[TestWith(['America/Chicago', '2026-03-08', '2026-03-08 06:00:00', '2026-03-09 05:00:00'])] // 23 hours
    #[TestWith(['America/Chicago', '2026-11-01', '2026-11-01 05:00:00', '2026-11-02 06:00:00'])] // 25 hours
    #[TestWith(['America/Phoenix', '2026-03-08', '2026-03-08 07:00:00', '2026-03-09 07:00:00'])] // No change in Arizona
    #[TestWith(['America/Santiago', '2026-09-06', '2026-09-06 04:00:00', '2026-09-07 03:00:00'])] // Starts at 1:00
    #[TestWith(['America/Havana', '2026-10-31', '2026-10-31 04:00:00', '2026-11-01 04:00:00'])] // Next day has 0:00 twice
    public function test_a_day_has_the_right_length_around_daylight_saving_changes(string $timezone, string $day, string $start, string $end): void
    {
        app(PortalTimezone::class)->save($timezone);

        $this->assertSame($start, PortalDay::start($day)->toDateTimeString());
        $this->assertSame($end, PortalDay::end($day)->toDateTimeString());
    }

    #[TestWith(['2026-03-08', '2026-03-08 05:59:59', '2026-03-08 06:00:00', '2026-03-09 04:59:59', '2026-03-09 05:00:00'])]
    #[TestWith(['2026-11-01', '2026-11-01 04:59:59', '2026-11-01 05:00:00', '2026-11-02 05:59:59', '2026-11-02 06:00:00'])]
    public function test_access_starts_and_stops_at_midnight_on_daylight_saving_days(string $day, string $before, string $first, string $last, string $after): void
    {
        $client = ApiClient::factory()->create(['starts_on' => $day, 'ends_on' => $day]);

        foreach ([$before => ApiClientState::Scheduled, $first => ApiClientState::Active, $last => ApiClientState::Active, $after => ApiClientState::Expired] as $utc => $state) {
            $this->travelTo(Carbon::parse($utc, 'UTC'));
            $this->assertSame($state, $client->state(), $utc);
        }
    }

    #[TestWith(['-', '12', '0', '-12:00', 'Jan 15, 2026 6:00 AM UTC-12:00'])]
    #[TestWith(['-', '8', '0', '-08:00', 'Jan 15, 2026 10:00 AM UTC-08:00'])]
    #[TestWith(['-', '05', '30', '-05:30', 'Jan 15, 2026 12:30 PM UTC-05:30'])]
    #[TestWith(['-', '0', '30', '-00:30', 'Jan 15, 2026 5:30 PM UTC-00:30'])]
    #[TestWith(['-', '0', '0', '+00:00', 'Jan 15, 2026 6:00 PM UTC+00:00'])]
    #[TestWith(['+', '5', '30', '+05:30', 'Jan 15, 2026 11:30 PM UTC+05:30'])]
    #[TestWith(['+', '8', '0', '+08:00', 'Jan 16, 2026 2:00 AM UTC+08:00'])]
    #[TestWith(['+', '12', '0', '+12:00', 'Jan 16, 2026 6:00 AM UTC+12:00'])]
    #[TestWith(['+', '14', '0', '+14:00', 'Jan 16, 2026 8:00 AM UTC+14:00'])]
    public function test_a_manual_offset_is_saved_and_shown_again(string $sign, string $hours, string $minutes, string $saved, string $shown): void
    {
        $this->signIn();
        $this->travelTo('2026-01-15 18:00:00');

        $this->putJson('/portal/settings/timezone', $this->offset($sign, $hours, $minutes))
            ->assertOk()->assertJsonPath('message', 'The timezone was saved.')->assertJsonPath('texts.current-time', $shown);

        $this->assertSame($saved, Option::values(['timezone'])['timezone']);
        $this->assertSame($saved, $this->timezoneOfNextRequest());
        $page = $this->get('/portal/settings')->assertOk()
            ->assertSee($shown)
            ->assertSee('<option value="manual" selected>', false)
            ->assertSee('<option value="'.$saved[0].'" selected>', false);
        $this->assertMatchesRegularExpression('/name="offset_hours"[^>]* value="'.(int) $hours.'"/', $page->getContent());
        $this->assertMatchesRegularExpression('/name="offset_minutes"[^>]* value="'.(int) $minutes.'"/', $page->getContent());
    }

    public function test_wrong_offsets_change_nothing(): void
    {
        $this->signIn();

        foreach ([
            [['', '5', '30'], 'offset_sign'],
            [['x', '5', '30'], 'offset_sign'],
            [[['+'], '5', '30'], 'offset_sign'],
            [['+', '', '30'], 'offset_hours'],
            [['+', '15', '0'], 'offset_hours'],
            [['+', '-5', '0'], 'offset_hours'],
            [['+', '5.5', '0'], 'offset_hours'],
            [['+', 'five', '0'], 'offset_hours'],
            [['+', '14', '1'], 'offset_hours'],
            [['-', '12', '1'], 'offset_hours'],
            [['+', '5', ''], 'offset_minutes'],
            [['+', '5', '60'], 'offset_minutes'],
            [['+', '5', '-1'], 'offset_minutes'],
        ] as [$parts, $field]) {
            $this->putJson('/portal/settings/timezone', $this->offset(...$parts))->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
        }
        $this->putJson('/portal/settings/timezone', ['timezone' => '+05:30'])->assertOnlyJsonValidationErrors('timezone');

        $this->assertDatabaseMissing('options', ['option_key' => 'timezone']);
    }

    public function test_a_named_timezone_replaces_an_offset_and_ignores_the_offset_fields(): void
    {
        $this->signIn();
        app(PortalTimezone::class)->save('+05:30');

        $this->put('/portal/settings/timezone', ['timezone' => 'Asia/Tokyo', 'offset_sign' => 'x', 'offset_hours' => '99'])
            ->assertSessionHasNoErrors()->assertRedirect('/portal/settings');

        $this->assertSame('Asia/Tokyo', $this->timezoneOfNextRequest());
    }

    #[TestWith(['+15:00'])]
    #[TestWith(['-12:01'])]
    #[TestWith(['-00:00'])]
    #[TestWith(["+05:30\n"])]
    public function test_a_wrong_saved_offset_is_not_used(string $saved): void
    {
        Option::store(['timezone' => $saved]);

        $this->assertSame('America/Chicago', $this->timezoneOfNextRequest());
    }

    public function test_access_dates_and_days_follow_a_manual_offset(): void
    {
        $this->signIn();
        app(PortalTimezone::class)->save('+05:30');
        $client = ApiClient::factory()->create(['starts_on' => '2026-06-10', 'ends_on' => '2026-06-20']);

        foreach ([
            '2026-06-09 18:29:59' => ApiClientState::Scheduled,
            '2026-06-09 18:30:00' => ApiClientState::Active,
            '2026-06-20 18:29:59' => ApiClientState::Active,
            '2026-06-20 18:30:00' => ApiClientState::Expired,
        ] as $utc => $state) {
            $this->travelTo(Carbon::parse($utc, 'UTC'));
            $this->assertSame($state, $client->state(), $utc);
        }
        $this->assertSame('2026-06-09 18:30:00', PortalDay::start('2026-06-10')->toDateTimeString());
        $this->assertSame('2026-06-10 18:30:00', PortalDay::end('2026-06-10')->toDateTimeString());

        $this->get("/portal/api-clients/{$client->id}/edit")
            ->assertSee('value="2026-06-10"', false)->assertSee('value="2026-06-20"', false)->assertSee('UTC+05:30 time');
    }

    private function offset(mixed $sign, string $hours, string $minutes): array
    {
        return ['timezone' => 'manual', 'offset_sign' => $sign, 'offset_hours' => $hours, 'offset_minutes' => $minutes];
    }

    private function timezoneOfNextRequest(): string
    {
        $this->app->forgetScopedInstances();

        return app(PortalTimezone::class)->name();
    }

    private function signIn(PortalRole $role = PortalRole::Admin): void
    {
        $this->actingAs(User::factory()->portal($role)->create());
    }
}
