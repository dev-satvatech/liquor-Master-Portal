<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Option;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use App\Models\ProductItem;
use Closure;
use Illuminate\Database\Query\Builder;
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

    public const SECONDS = 'cache_seconds';

    public const VERSION = 'cache_version';

    private const PREFIX = 'catalog:';

    /** A change to one of these clears the cache, see AppServiceProvider. */
    public const MODELS = [
        Brand::class,
        Category::class,
        Department::class,
        Media::class,
        ProductBarcode::class,
        ProductFamily::class,
        ProductItem::class,
        ProductFamilyMeta::class,
    ];

    private bool $changed = false;

    public function isEnabled(): bool
    {
        return $this->enabledIn(Option::values([self::ENABLED]));
    }

    /**
     * How long a response is kept at most.
     */
    public function seconds(): int
    {
        return $this->secondsIn(Option::values([self::SECONDS]));
    }

    /**
     * Also starts a new version, so nothing from an earlier time comes back and
     * nothing is kept longer than the new time. Without seconds, the time stays the same.
     */
    public function setEnabled(bool $enabled, ?int $seconds = null): void
    {
        Option::store([
            self::ENABLED => $enabled ? '1' : '0',
            self::VERSION => $this->newVersion(),
            ...($seconds === null ? [] : [self::SECONDS => (string) $seconds]),
        ]);
    }

    /**
     * Older entries are not used again. The hourly portal:prune-cache deletes them.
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
        $options = Option::values([self::ENABLED, self::SECONDS, self::VERSION]);

        if (! $this->enabledIn($options)) {
            return $content();
        }

        return Cache::remember(
            $this->prefixIn($options).hash('sha256', serialize($key)),
            $this->secondsIn($options),
            $content,
        );
    }

    /**
     * Deletes the entries of earlier versions from the cache table.
     *
     * @param  Builder  $entries  a query on the cache table
     * @param  string  $storePrefix  what the store puts before every key
     */
    public function deleteEarlierVersions(Builder $entries, string $storePrefix): void
    {
        $entries->whereLike('key', $storePrefix.self::PREFIX.'%')
            ->whereNotLike('key', $storePrefix.$this->prefixIn(Option::values([self::VERSION])).'%')
            ->delete();
    }

    /**
     * @param  array<string, ?string>  $options
     */
    private function prefixIn(array $options): string
    {
        return self::PREFIX.($options[self::VERSION] ?? 'first').':';
    }

    /**
     * @param  array<string, ?string>  $options
     */
    private function secondsIn(array $options): int
    {
        return (int) ($options[self::SECONDS] ?? config('portal.cache.seconds'));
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
