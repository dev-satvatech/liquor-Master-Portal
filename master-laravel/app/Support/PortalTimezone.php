<?php

namespace App\Support;

use App\Models\Option;
use Carbon\CarbonInterface;
use DateTimeZone;

/**
 * The timezone of the portal, for showing dates and for calendar days. The database always stores UTC.
 *
 * It is a name such as America/Chicago, or a manual offset from UTC such as +05:30. PHP accepts both as a
 * timezone. A manual offset is the same all year, so it has no daylight saving time.
 */
class PortalTimezone
{
    public const OPTION = 'timezone';

    /** The earliest and latest offsets in use anywhere, in minutes. */
    private const MIN_OFFSET = -12 * 60;

    private const MAX_OFFSET = 14 * 60;

    private const UNITED_STATES = [
        'America/New_York' => 'Eastern Time, New York',
        'America/Chicago' => 'Central Time, Chicago',
        'America/Denver' => 'Mountain Time, Denver',
        'America/Phoenix' => 'Arizona, Phoenix',
        'America/Los_Angeles' => 'Pacific Time, Los Angeles',
        'America/Anchorage' => 'Alaska, Anchorage',
        'Pacific/Honolulu' => 'Hawaii, Honolulu',
    ];

    private bool $loaded = false;

    private ?string $saved = null;

    /**
     * The saved timezone, or the one in the config when none was saved or PHP does not know it.
     * Read from the database once per request.
     */
    public function name(): string
    {
        if (! $this->loaded) {
            $saved = Option::values([self::OPTION])[self::OPTION] ?? null;
            $this->saved = $saved !== null && (self::isOffset($saved) || in_array($saved, DateTimeZone::listIdentifiers(), true)) ? $saved : null;
            $this->loaded = true;
        }

        return $this->saved ?? config('portal.timezone');
    }

    public function save(string $timezone): void
    {
        Option::store([self::OPTION => $timezone]);
        $this->loaded = false;
    }

    /**
     * The timezone as shown to users: America/Chicago or UTC+05:30.
     */
    public function label(): string
    {
        return self::isOffset($this->name()) ? 'UTC'.$this->name() : $this->name();
    }

    /**
     * A stored UTC date as text in the portal timezone.
     */
    public function format(CarbonInterface $date, bool $seconds = false): string
    {
        return $this->day($date).' '.$this->time($date, $seconds);
    }

    /**
     * Only the day of format(), such as Dec 29, 2026.
     */
    public function day(CarbonInterface $date): string
    {
        return $date->copy()->setTimezone($this->name())->format('M j, Y');
    }

    /**
     * Only the time of format(), such as 3:26 AM CST.
     */
    public function time(CarbonInterface $date, bool $seconds = false): string
    {
        $local = $date->copy()->setTimezone($this->name());

        return $local->format($seconds ? 'g:i:s A ' : 'g:i A ').(self::isOffset($this->name()) ? $this->label() : $local->format('T'));
    }

    /**
     * An offset as PHP writes it, such as -05:30. Null when it is outside UTC-12:00 to UTC+14:00.
     */
    public static function offset(string $sign, int $hours, int $minutes): ?string
    {
        $total = ($sign === '-' ? -1 : 1) * ($hours * 60 + $minutes);

        if ($hours < 0 || $minutes < 0 || $minutes > 59 || $total < self::MIN_OFFSET || $total > self::MAX_OFFSET) {
            return null;
        }

        return sprintf('%s%02d:%02d', $total < 0 ? '-' : '+', $hours, $minutes);
    }

    /**
     * The parts of an offset for the form. Null for a named timezone.
     *
     * @return ?array{sign: string, hours: int, minutes: int}
     */
    public static function offsetParts(string $timezone): ?array
    {
        if (! preg_match('/^([+-])(\d{2}):(\d{2})$/D', $timezone, $parts) || self::offset($parts[1], (int) $parts[2], (int) $parts[3]) !== $timezone) {
            return null;
        }

        return ['sign' => $parts[1], 'hours' => (int) $parts[2], 'minutes' => (int) $parts[3]];
    }

    public static function isOffset(string $timezone): bool
    {
        return self::offsetParts($timezone) !== null;
    }

    /**
     * All timezones for a select, in groups. The usual ones for the United States come first.
     *
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    public static function options(): array
    {
        $groups = ['US' => ['label' => 'United States', 'options' => self::UNITED_STATES]];

        foreach (DateTimeZone::listIdentifiers() as $name) {
            if (! isset(self::UNITED_STATES[$name])) {
                [$region, $city] = [...explode('/', $name, 2), $name];
                $groups[$region] ??= ['label' => $region, 'options' => []];
                $groups[$region]['options'][$name] = str_replace(['_', '/'], [' ', ', '], $city);
            }
        }

        return $groups;
    }
}
