<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * How often old sign-in logs are deleted.
 */
enum CleanupFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Every day',
            self::Weekly => 'Every Monday',
            self::Monthly => 'On the 1st of every month',
        };
    }

    /**
     * The first planned moment after the given one.
     *
     * @param  string  $time  such as 03:30, in the timezone
     */
    public function next(CarbonImmutable $after, string $time, string $timezone): CarbonImmutable
    {
        $local = $after->setTimezone($timezone);
        $day = match ($this) {
            self::Daily => $local->startOfDay(),
            self::Weekly => $local->startOfWeek(CarbonImmutable::MONDAY),
            self::Monthly => $local->startOfMonth(),
        };

        while (($next = $day->setTimeFromTimeString($time)) <= $after) {
            $day = match ($this) {
                self::Daily => $day->addDay(),
                self::Weekly => $day->addWeek(),
                self::Monthly => $day->addMonth(),
            };
        }

        return $next->utc();
    }
}
