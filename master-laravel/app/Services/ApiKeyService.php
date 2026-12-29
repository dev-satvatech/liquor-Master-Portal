<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\ApiKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * Two, so a website can change to a new key without downtime.
     */
    public const MAX_WORKING_KEYS = 2;

    private const PREFIX = 'lmp_';

    /**
     * Returns the key itself, which cannot be shown again later, or null when
     * the client already has the maximum number of working keys.
     */
    public function create(ApiClient $client): ?string
    {
        return DB::transaction(function () use ($client): ?string {
            // Two requests at the same time follow each other.
            $client = ApiClient::whereKey($client->id)->lockForUpdate()->firstOrFail();

            if ($client->workingKeys()->count() >= self::MAX_WORKING_KEYS) {
                return null;
            }

            $key = self::PREFIX.Str::random(48);
            $client->keys()->create([
                'key_start' => Str::substr($key, 0, Str::length(self::PREFIX) + 6),
                'key_hash' => ApiKey::hash($key),
            ]);

            return $key;
        });
    }

    /**
     * A cancelled key stays in the list and can never work again.
     */
    public function cancel(ApiKey $key): void
    {
        ApiKey::whereKey($key->id)->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
    }
}
