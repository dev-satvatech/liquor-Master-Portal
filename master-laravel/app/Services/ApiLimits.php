<?php

namespace App\Services;

use App\Enums\ApiLimit;
use App\Models\ApiKey;
use App\Models\Option;

/**
 * The limits of API keys: the defaults from the Settings page, and the custom ones of a key.
 * Read from the database on every API request, so a change counts from the next request on.
 */
class ApiLimits
{
    /**
     * The saved defaults, or the ones in the config when none were saved.
     *
     * @return array<string, int> by ApiLimit value
     */
    public function defaults(): array
    {
        $saved = Option::values(array_map(fn (ApiLimit $limit): string => $limit->option(), ApiLimit::cases()));
        $defaults = [];

        foreach (ApiLimit::cases() as $limit) {
            $defaults[$limit->value] = (int) ($saved[$limit->option()] ?? config("portal.api.limits.{$limit->value}"));
        }

        return $defaults;
    }

    /**
     * @param  array<string, int|string>  $limits  by ApiLimit value
     */
    public function saveDefaults(array $limits): void
    {
        $options = [];

        foreach (ApiLimit::cases() as $limit) {
            $options[$limit->option()] = (string) (int) $limits[$limit->value];
        }

        Option::store($options);
    }

    /**
     * What counts for this key: its own limits, and the defaults for the rest.
     *
     * @return array<string, int> by ApiLimit value
     */
    public function for(ApiKey $key): array
    {
        return [...$this->defaults(), ...$key->customLimits()];
    }
}
