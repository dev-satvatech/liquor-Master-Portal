<?php

namespace App\Models;

use App\Enums\ApiClientState;
use App\Enums\ApiClientStatus;
use App\Enums\ApiKeyStatus;
use App\Support\PortalTimezone;
use Carbon\CarbonImmutable;
use Database\Factories\ApiClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A client website that may use the API. starts_on and ends_on are calendar days
 * in the portal timezone, and both days are included.
 */
#[Fillable(['name', 'website_url', 'contact_name', 'contact_email', 'notes', 'status', 'starts_on', 'ends_on'])]
class ApiClient extends Model
{
    /** @use HasFactory<ApiClientFactory> */
    use HasFactory;

    /** Filter value for websites that endingSoon() finds. Not a state: they still have access. */
    public const ENDING_SOON = 'ending_soon';

    public const ENDING_SOON_DAYS = 30;

    public const RECENT_KEY_EVENTS = 20;

    /**
     * Today in the portal timezone, as Y-m-d.
     */
    public static function today(): string
    {
        return now(app(PortalTimezone::class)->name())->toDateString();
    }

    public function state(): ApiClientState
    {
        $today = self::today();

        return match (true) {
            $this->status !== ApiClientStatus::Active => ApiClientState::Suspended,
            $this->ends_on->toDateString() < $today => ApiClientState::Expired,
            $this->starts_on->toDateString() > $today => ApiClientState::Scheduled,
            default => ApiClientState::Active,
        };
    }

    /**
     * Must give the same answer as state().
     *
     * @param  Builder<self>  $query
     */
    public function scopeInState(Builder $query, ApiClientState $state): void
    {
        $today = self::today();

        if ($state === ApiClientState::Suspended) {
            $query->where('status', ApiClientStatus::Suspended);

            return;
        }

        $query->where('status', ApiClientStatus::Active);

        match ($state) {
            ApiClientState::Expired => $query->whereDate('ends_on', '<', $today),
            ApiClientState::Scheduled => $query->whereDate('starts_on', '>', $today)->whereDate('ends_on', '>=', $today),
            default => $query->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today),
        };
    }

    /**
     * Websites with access today whose last day is at most ENDING_SOON_DAYS days away.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEndingSoon(Builder $query): void
    {
        $query->inState(ApiClientState::Active)
            ->whereDate('ends_on', '<=', CarbonImmutable::parse(self::today())->addDays(self::ENDING_SOON_DAYS)->toDateString());
    }

    /**
     * @return HasMany<ApiKey, $this>
     */
    public function keys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * Keys that were not cancelled. Paused keys are included.
     *
     * @return HasMany<ApiKey, $this>
     */
    public function openKeys(): HasMany
    {
        return $this->keys()->whereNull('cancelled_at');
    }

    /**
     * Keys that were not paused or cancelled.
     *
     * @return HasMany<ApiKey, $this>
     */
    public function activeKeys(): HasMany
    {
        return $this->keys()->inStatus(ApiKeyStatus::Active);
    }

    /**
     * The newest times a key of this website was paused or resumed.
     *
     * @return Collection<int, ApiKeyEvent>
     */
    public function recentKeyEvents(): Collection
    {
        return ApiKeyEvent::with('key')->whereIn('api_key_id', $this->keys()->select('id'))
            ->latest('id')->limit(self::RECENT_KEY_EVENTS)->get();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApiClientStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }
}
