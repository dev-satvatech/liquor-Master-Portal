<?php

namespace App\Services;

use App\Enums\ApiClientState;
use App\Enums\ProductStatus;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Models\Brand;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the dashboard shows. A user only gets the parts whose pages they may open,
 * so Staff gets nothing about client websites and their requests.
 */
class Dashboard
{
    private const RECENT_REQUESTS = 8;

    /**
     * @return list<array{label: string, value: int, note: string, url: string|null}>
     */
    public function numbers(User $user): array
    {
        $numbers = [];

        if ($user->can('viewAny', ProductFamily::class)) {
            $numbers[] = $this->products('Product families', ProductFamily::query(), 'product_family_status', route('portal.products.index'));
        }

        if ($user->can('viewAny', ProductItem::class)) {
            // Items are listed per product family, so there is no page with all of them.
            $numbers[] = $this->products('Product items', ProductItem::query(), 'product_item_status', null);
        }

        if ($user->can('viewAny', Brand::class)) {
            $numbers[] = [
                'label' => 'Brands',
                'value' => Brand::count(),
                'note' => number_format(Brand::where('brand_is_active', true)->count()).' active',
                'url' => route('portal.brands.index'),
            ];
        }

        if ($user->can('viewAny', ApiClient::class)) {
            $numbers[] = [
                'label' => 'Active client websites',
                'value' => ApiClient::inState(ApiClientState::Active)->count(),
                'note' => 'Of '.number_format(ApiClient::count()).' in total',
                'url' => route('portal.api-clients.index', ['status' => ApiClientState::Active->value]),
            ];
        }

        return $numbers;
    }

    /**
     * Each count is the number of rows on the page it links to. Null when the user may see none of them.
     *
     * @return list<array{count: int, tone: string, title: string, note: string, url: string}>|null
     */
    public function attention(User $user): ?array
    {
        $seesProducts = $user->can('viewAny', ProductFamily::class);
        $seesClients = $user->can('viewAny', ApiClient::class);

        if (! $seesProducts && ! $seesClients) {
            return null;
        }

        $entries = [];

        if ($seesClients) {
            $entries[] = [
                'count' => ApiClient::inState(ApiClientState::Expired)->count(),
                'tone' => 'danger',
                'title' => 'Expired client websites',
                'note' => 'Their API access has ended',
                'url' => route('portal.api-clients.index', ['status' => ApiClientState::Expired->value]),
            ];
            $entries[] = [
                'count' => ApiClient::endingSoon()->count(),
                'tone' => 'warning',
                'title' => 'Client websites ending soon',
                'note' => 'Access ends within '.ApiClient::ENDING_SOON_DAYS.' days',
                'url' => route('portal.api-clients.index', ['status' => ApiClient::ENDING_SOON]),
            ];
        }

        if ($seesProducts) {
            $entries[] = [
                'count' => ProductFamily::withoutImages()->count(),
                'tone' => 'warning',
                'title' => 'Product families without images',
                'note' => 'No image on the product family itself',
                'url' => route('portal.products.index', ['missing' => 'image']),
            ];
            $entries[] = [
                'count' => ProductFamily::withItemWithoutBarcode()->count(),
                'tone' => 'warning',
                'title' => 'Product families missing a barcode',
                'note' => 'At least one item has no barcode',
                'url' => route('portal.products.index', ['missing' => 'barcode']),
            ];
        }

        return array_values(array_filter($entries, fn (array $entry): bool => $entry['count'] > 0));
    }

    /**
     * The newest requests. The log can hold millions of rows, so it is not counted.
     *
     * @return Collection<int, ApiRequestLog>|null Null when the user may not see the request log.
     */
    public function recentRequests(User $user): ?Collection
    {
        if (! $user->can('viewAny', ApiRequestLog::class)) {
            return null;
        }

        return ApiRequestLog::with('client:id,name')->latest()->latest('id')->limit(self::RECENT_REQUESTS)->get();
    }

    /**
     * @param  Builder<ProductFamily>|Builder<ProductItem>  $query
     * @return array{label: string, value: int, note: string, url: string|null}
     */
    private function products(string $label, Builder $query, string $statusColumn, ?string $url): array
    {
        $total = $query->count();
        $published = $query->where($statusColumn, ProductStatus::Published)->count();

        return [
            'label' => $label,
            'value' => $total,
            'note' => number_format($published).' published, '.number_format($total - $published).' draft',
            'url' => $url,
        ];
    }
}
