<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * A calendar day as typed in the portal, in the portal timezone.
 */
class PortalDay
{
    /**
     * The moment the day starts, in UTC as the database stores it. Null when the text is not a date (Y-m-d).
     */
    public static function start(string $day): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($day, app(PortalTimezone::class)->name())->utc();
    }

    /**
     * The moment the next day starts. Not always 24 hours later, because of daylight saving time.
     */
    public static function end(string $day): ?CarbonImmutable
    {
        return self::start($day)?->setTimezone(app(PortalTimezone::class)->name())->addDay()->startOfDay()->utc();
    }
}
