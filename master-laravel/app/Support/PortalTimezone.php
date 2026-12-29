<?php

namespace App\Support;

use App\Models\Option;
use DateTimeZone;

/**
 * The timezone of the portal, for showing dates and for calendar days. The database always stores UTC.
 */
class PortalTimezone
{
    public const OPTION = 'timezone';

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
            $this->saved = in_array($saved, DateTimeZone::listIdentifiers(), true) ? $saved : null;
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
