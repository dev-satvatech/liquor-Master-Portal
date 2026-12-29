<?php

namespace App\Models;

use App\Enums\ApiKeyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A key of a client website. Only its hash is stored. Keys are created, paused,
 * resumed and cancelled by ApiKeyService.
 */
#[Fillable(['label', 'key_start', 'key_hash'])]
#[Hidden(['key_hash'])]
class ApiKey extends Model
{
    /**
     * Keys are long and random, so a fast hash is safe and can be looked up directly.
     */
    public static function hash(#[\SensitiveParameter] string $key): string
    {
        return hash('sha256', $key);
    }

    public function status(): ApiKeyStatus
    {
        return match (true) {
            $this->cancelled_at !== null => ApiKeyStatus::Cancelled,
            $this->paused_at !== null => ApiKeyStatus::Paused,
            default => ApiKeyStatus::Active,
        };
    }

    /**
     * Must give the same answer as status().
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStatus(Builder $query, ApiKeyStatus $status): void
    {
        match ($status) {
            ApiKeyStatus::Cancelled => $query->whereNotNull('cancelled_at'),
            ApiKeyStatus::Paused => $query->whereNull('cancelled_at')->whereNotNull('paused_at'),
            ApiKeyStatus::Active => $query->whereNull('cancelled_at')->whereNull('paused_at'),
        };
    }

    /**
     * @return HasMany<ApiKeyEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ApiKeyEvent::class);
    }

    /**
     * @return BelongsTo<ApiClient, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class, 'api_client_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'paused_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }
}
