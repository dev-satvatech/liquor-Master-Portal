<?php

namespace App\Console\Commands;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Laravel only deletes an expired entry from the cache table when it is read again,
 * and entries from before the catalog cache was cleared never are.
 */
#[Signature('portal:prune-cache')]
#[Description('Delete expired entries from the cache table.')]
class PruneCache extends Command
{
    public function handle(): int
    {
        if (Cache::getStore() instanceof DatabaseStore) {
            $store = config('cache.stores.'.config('cache.default'));

            DB::connection($store['connection'])->table($store['table'])->where('expiration', '<=', now()->getTimestamp())->delete();
        }

        return self::SUCCESS;
    }
}
