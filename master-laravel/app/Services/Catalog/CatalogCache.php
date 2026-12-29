<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Option;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Keeps published catalog responses, which are the same for every client website.
 * Never put anything in it that depends on the website, its key or a portal user.
 *
 * Every entry belongs to a version. Clearing the cache starts a new version, so a
 * response that was still being made from older data is never used afterwards.
 */
class CatalogCache
{
    public const ENABLED = 'cache_enabled';

    public const VERSION = 'cache_version';

    /** A change to one of these clears the cache, see AppServiceProvider. */
    public const MODELS = [
        Brand::class,
        Category::class,
        Department::class,
        Media::class,
        ProductBarcode::class,
        ProductFamily::class,
        ProductItem::class,
        ProductItemMeta::class,
    ];

    private bool $changed = false;

    public function isEnabled(): bool
    {
        return $this->enabledIn(Option::values([self::ENABLED]));
    }

    /**
     * Also starts a new version, so nothing from an earlier time comes back.
     */
    public function setEnabled(bool $enabled): void
    {
        Option::store([self::ENABLED => $enabled ? '1' : '0', self::VERSION => $this->newVersion()]);
    }

    /**
     * Older entries are not used again. They expire by themselves.
     */
    public function clear(): void
    {
        Option::store([self::VERSION => $this->newVersion()]);
    }

    /**
     * Call this after a catalog change that fires no model events, such as a bulk
     * delete. In a transaction the cache is cleared once, after the commit: earlier,
     * another request could still put the old data in the new version.
     */
    public function catalogChanged(): void
    {
        $this->changed = true;

        DB::afterCommit(function (): void {
            if ($this->changed) {
                $this->clear();
                $this->changed = false;
            }
        });
    }

    /**
     * @param  array<int|string, mixed>  $key  everything the content depends on
     * @param  Closure(): string  $content
     */
    public function remember(array $key, Closure $content): string
    {
        // Read before the catalog, see the class comment.
        $options = Option::values([self::ENABLED, self::VERSION]);

        if (! $this->enabledIn($options)) {
            return $content();
        }

        return Cache::remember(
            'catalog:'.($options[self::VERSION] ?? 'first').':'.hash('sha256', serialize($key)),
            now()->addMinutes(config('portal.cache.minutes')),
            $content,
        );
    }

    /**
     * @param  array<string, ?string>  $options
     */
    private function enabledIn(array $options): bool
    {
        return (bool) ($options[self::ENABLED] ?? config('portal.cache.enabled'));
    }

    private function newVersion(): string
    {
        return Str::random(16);
    }
}
