<?php

namespace App\Support;

use App\Models\Option;

/**
 * The settings of the automatic cleanup of the sign-in logs. LoginLog::prunable() uses them.
 */
class LoginLogCleanup
{
    public const ENABLED = 'login_log_cleanup_enabled';

    public const DAYS = 'login_log_cleanup_days';

    /**
     * The saved settings, or the ones in the config when none were saved.
     *
     * @return array{enabled: bool, days: int}
     */
    public function settings(): array
    {
        $saved = Option::values([self::ENABLED, self::DAYS]);

        return [
            'enabled' => (bool) ($saved[self::ENABLED] ?? config('portal.login_log_cleanup.enabled')),
            'days' => (int) ($saved[self::DAYS] ?? config('portal.login_log_cleanup.days')),
        ];
    }

    public function save(bool $enabled, int $days): void
    {
        Option::store([self::ENABLED => $enabled ? '1' : '0', self::DAYS => (string) $days]);
    }

    public function summary(): string
    {
        ['enabled' => $enabled, 'days' => $days] = $this->settings();

        return $enabled
            ? 'Automatic cleanup is on. Sign-in logs older than '.number_format($days).($days === 1 ? ' day' : ' days').' are deleted.'
            : 'Automatic cleanup is off. Sign-in logs are kept until it is turned on.';
    }
}
