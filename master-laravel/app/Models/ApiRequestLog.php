<?php

namespace App\Models;

use App\Services\ApiKeyService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One API request. The website name is stored too, because the log outlives a deleted website.
 */
#[Fillable(['api_client_id', 'client_name', 'key_start', 'method', 'address', 'status', 'duration_ms', 'ip_address'])]
class ApiRequestLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    private const MAX_ADDRESS = 500;

    public static function record(Request $request, int $status, int $durationMs, ?ApiClient $client, ?ApiKey $key): self
    {
        return self::create([
            'api_client_id' => $client?->id,
            'client_name' => $client?->name,
            'key_start' => $key?->key_start,
            'method' => Str::limit($request->method(), 10, ''),
            'address' => self::address($request),
            'status' => $status,
            'duration_ms' => $durationMs,
            'ip_address' => $request->ip(),
        ]);
    }

    /**
     * The path and query. Someone may put an API key there by mistake, and a key must never be stored.
     */
    private static function address(Request $request): string
    {
        $address = mb_scrub(rawurldecode($request->getRequestUri()));
        $address = preg_replace('/'.ApiKeyService::PREFIX.'\w*/i', '[key removed]', $address) ?? '';

        return mb_substr($address, 0, self::MAX_ADDRESS);
    }

    /**
     * What the daily cleanup deletes, see routes/console.php.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::where('created_at', '<', now()->subDays(config('portal.api.log_days')));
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
        return ['status' => 'integer', 'duration_ms' => 'integer'];
    }
}
