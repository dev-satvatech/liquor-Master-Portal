<?php

namespace App\Models;

use App\Enums\ApiKeyStatus;
use App\Enums\ApiLimit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

/**
 * A key of a client website. The hash checks API requests. The encrypted copy is only there to
 * show the key in the portal, so API access keeps working when APP_KEY changes.
 * Keys are created, paused, resumed, cancelled and deleted by ApiKeyService.
 */
#[Fillable([
    'label', 'key_start', 'key_hash', 'key_encrypted',
    'requests_per_minute', 'requests_per_hour', 'requests_per_day', 'timeout_seconds', 'max_payload_kb',
])]
#[Hidden(['key_hash', 'key_encrypted'])]
class ApiKey extends Model
{
    /**
     * Keys are long and random, so a fast hash is safe and can be looked up directly.
     */
    public static function hash(#[\SensitiveParameter] string $key): string
    {
        return hash('sha256', $key);
    }

    /**
     * The full key. Null when it is not stored, or was encrypted with another APP_KEY.
     */
    public function fullKey(): ?string
    {
        if ($this->key_encrypted === null) {
            return null;
        }

        try {
            $key = Crypt::decryptString($this->key_encrypted);
        } catch (DecryptException) {
            return null;
        }

        return hash_equals($this->key_hash, self::hash($key)) ? $key : null;
    }

    /**
     * Only the limits that differ from the defaults, see App\Services\ApiLimits.
     *
     * @return array<string, int> by ApiLimit value
     */
    public function customLimits(): array
    {
        return array_filter($this->only(array_column(ApiLimit::cases(), 'value')), fn (?int $limit): bool => $limit !== null);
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
        return [
            ...array_fill_keys(array_column(ApiLimit::cases(), 'value'), 'integer'),
            'last_used_at' => 'datetime',
            'paused_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
