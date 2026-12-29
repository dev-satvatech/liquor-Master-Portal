<?php

namespace App\Console\Commands;

use App\Services\Catalog\CatalogCache;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Laravel only deletes an expired entry from the cache table when it is read again,
 * and entries from before the catalog cache was cleared never are. Those are deleted
 * without waiting until they expire, because the cache can be set to keep them long.
 */
#[Signature('portal:prune-cache')]
#[Description('Delete expired and cleared entries from the cache table.')]
class PruneCache extends Command
{
    public function handle(CatalogCache $cache): int
    {
        $current = Cache::getStore();

        if ($current instanceof DatabaseStore) {
            $store = config('cache.stores.'.config('cache.default'));

            $entries = DB::connection($store['connection'])->table($store['table']);

            $entries->clone()->where('expiration', '<=', now()->getTimestamp())->delete();
            $cache->deleteEarlierVersions($entries->clone(), $current->getPrefix());
        }

        return self::SUCCESS;
    }
}
