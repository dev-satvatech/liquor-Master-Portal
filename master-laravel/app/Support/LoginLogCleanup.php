<?php

namespace App\Support;

use App\Enums\CleanupFrequency;
use App\Models\LoginLog;
use App\Models\Option;
use Carbon\CarbonImmutable;

/**
 * The automatic cleanup of the sign-in logs: its settings, its plan and the cleanup itself.
 *
 * The portal:clean-login-logs command asks every minute if it is due. A cleanup that was
 * missed, because the server was down, therefore runs as soon as the server is back.
 */
class LoginLogCleanup
{
    public const ENABLED = 'login_log_cleanup_enabled';

    public const FREQUENCY = 'login_log_cleanup_frequency';

    public const TIME = 'login_log_cleanup_time';

    public const DAYS = 'login_log_cleanup_days';

    /** The next cleanup is the first planned moment after this one: when the settings were saved or the cleanup ran. */
    public const PLANNED_FROM = 'login_log_cleanup_planned_from';

    public const LAST_RUN = 'login_log_cleanup_last_run';

    public function __construct(private PortalTimezone $timezone) {}

    /**
     * The saved settings, or the ones in the config when none were saved.
     *
     * @return array{enabled: bool, frequency: CleanupFrequency, time: string, days: int, planned_from: ?CarbonImmutable, last_run: ?CarbonImmutable}
     */
    public function settings(): array
    {
        $saved = Option::values([self::ENABLED, self::FREQUENCY, self::TIME, self::DAYS, self::PLANNED_FROM, self::LAST_RUN]);
        $config = config('portal.login_log_cleanup');
        $moment = fn (string $key): ?CarbonImmutable => isset($saved[$key]) ? CarbonImmutable::parse($saved[$key], 'UTC') : null;

        return [
            'enabled' => (bool) ($saved[self::ENABLED] ?? $config['enabled']),
            'frequency' => CleanupFrequency::from($saved[self::FREQUENCY] ?? $config['frequency']),
            'time' => $saved[self::TIME] ?? $config['time'],
            'days' => (int) ($saved[self::DAYS] ?? $config['days']),
            'planned_from' => $moment(self::PLANNED_FROM),
            'last_run' => $moment(self::LAST_RUN),
        ];
    }

    public function save(bool $enabled, CleanupFrequency $frequency, string $time, int $days): void
    {
        Option::store([
            self::ENABLED => $enabled ? '1' : '0',
            self::FREQUENCY => $frequency->value,
            self::TIME => $time,
            self::DAYS => (string) $days,
            self::PLANNED_FROM => now()->utc()->toDateTimeString(),
        ]);
    }

    /**
     * Null while the cleanup is off. In the past when it is due and has not run yet.
     */
    public function next(): ?CarbonImmutable
    {
        $settings = $this->settings();

        return $settings['enabled']
            ? $settings['frequency']->next($settings['planned_from'] ?? CarbonImmutable::now(), $settings['time'], $this->timezone->name())
            : null;
    }

    /**
     * Deletes the old logs when the cleanup is due.
     *
     * @return ?int the number of deleted logs, or null when it is not due
     */
    public function runIfDue(): ?int
    {
        $settings = $this->settings();

        // Turned on in the config and never saved: plan from now on.
        if ($settings['enabled'] && $settings['planned_from'] === null) {
            Option::store([self::PLANNED_FROM => now()->utc()->toDateTimeString()]);

            return null;
        }

        if (! $this->next()?->lessThanOrEqualTo(now())) {
            return null;
        }

        $deleted = (new LoginLog)->pruneAll();
        $now = now()->utc()->toDateTimeString();
        Option::store([self::PLANNED_FROM => $now, self::LAST_RUN => $now]);

        return $deleted;
    }

    /**
     * What the Settings card shows. The keys are the data-text names in the view.
     *
     * @return array<string, string>
     */
    public function texts(): array
    {
        ['days' => $days, 'last_run' => $lastRun] = $this->settings();
        $next = $this->next();

        return [
            'cleanup-days' => number_format($days).($days === 1 ? ' day' : ' days'),
            'cleanup-next' => match (true) {
                $next === null => 'Off',
                // The command runs every minute, so this long after the planned time the scheduler is not running.
                $next->lessThan(now()->subMinutes(5)) => 'Late. The server does not run the scheduled tasks, see README.md.',
                default => $this->timezone->format($next),
            },
            'cleanup-last' => $lastRun ? $this->timezone->format($lastRun) : 'Not yet',
            'cleanup-count' => number_format(LoginLog::count()),
        ];
    }
}
