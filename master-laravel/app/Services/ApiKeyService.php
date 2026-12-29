<?php

namespace App\Services;

use App\Enums\ApiKeyAction;
use App\Enums\ApiKeyStatus;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * Two, so a website can change to a new key without downtime. Paused keys count too,
     * so resuming a key can never exceed it.
     */
    public const MAX_KEYS = 2;

    public const PREFIX = 'lmp_';

    /**
     * Returns the key itself, which cannot be shown again later, or null when
     * the client already has the maximum number of keys.
     */
    public function create(ApiClient $client, ?string $label = null): ?string
    {
        return DB::transaction(function () use ($client, $label): ?string {
            // Two requests at the same time follow each other.
            $client = ApiClient::whereKey($client->id)->lockForUpdate()->firstOrFail();

            if ($client->openKeys()->count() >= self::MAX_KEYS) {
                return null;
            }

            $key = self::PREFIX.Str::random(48);
            $client->keys()->create([
                'label' => $label,
                'key_start' => Str::substr($key, 0, Str::length(self::PREFIX) + 6),
                'key_hash' => ApiKey::hash($key),
            ]);

            return $key;
        });
    }

    /**
     * Pauses or resumes a key and records who did it. Returns the key as it is afterwards.
     * Nothing changes when the key already has that status, or when it was cancelled.
     */
    public function change(ApiKey $key, ApiKeyAction $action, User $user): ApiKey
    {
        return DB::transaction(function () use ($key, $action, $user): ApiKey {
            // Two administrators at the same time follow each other.
            $key = ApiKey::whereKey($key->id)->lockForUpdate()->firstOrFail();
            $from = $action === ApiKeyAction::Paused ? ApiKeyStatus::Active : ApiKeyStatus::Paused;

            if ($key->status() === $from) {
                $key->forceFill(['paused_at' => $action === ApiKeyAction::Paused ? now() : null])->save();
                $key->events()->create([
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_email' => $user->email,
                    'action' => $action,
                ]);
            }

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
