<?php

namespace App\Services;

use App\Enums\ApiKeyAction;
use App\Enums\ApiKeyStatus;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiKeyEvent;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiKeyService
{
    public const PREFIX = 'lmp_';

    /**
     * Returns the key itself. A website can have any number of keys.
     */
    public function create(ApiClient $client, ?string $label = null): string
    {
        $key = self::PREFIX.Str::random(48);
        $client->keys()->create([
            'label' => $label,
            'key_start' => Str::substr($key, 0, Str::length(self::PREFIX) + 6),
            'key_hash' => ApiKey::hash($key),
            'key_encrypted' => Crypt::encryptString($key),
        ]);

        return $key;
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
                ApiKeyEvent::record($key, $action, $user);
            }

            return $key;
        });
    }

    /**
     * The full key, and a record of who asked for it. Null when it cannot be shown, see ApiKey::fullKey().
     */
    public function reveal(ApiKey $key, User $user): ?string
    {
        $fullKey = $key->fullKey();

        if ($fullKey !== null) {
            ApiKeyEvent::record($key, ApiKeyAction::Viewed, $user);
        }

        return $fullKey;
    }

    /**
     * A cancelled key stays in the list and can never work again, so its encrypted copy is removed.
     */
    public function cancel(ApiKey $key): void
    {
        ApiKey::whereKey($key->id)->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'key_encrypted' => null]);
    }

    /**
     * Removes a key from the list for good. It stops working at once, and the history shows who deleted it.
     */
    public function delete(ApiKey $key, User $user): void
    {
        DB::transaction(function () use ($key, $user): void {
            // Someone else can delete it at the same time.
            $key = ApiKey::whereKey($key->id)->lockForUpdate()->first();

            if ($key !== null) {
                ApiKeyEvent::record($key, ApiKeyAction::Deleted, $user);
                $key->delete();
            }
        });
    }
}
