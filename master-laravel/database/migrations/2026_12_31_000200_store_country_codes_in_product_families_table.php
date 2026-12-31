<?php

use App\Support\Countries;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The country was free text until now. Names such as "United States" become codes such
 * as "US". A value that is not a known country stays as it is and can be changed in the portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $changed = 0;

            foreach (DB::table('product_families')->whereNotNull('product_family_country')->distinct()->pluck('product_family_country') as $country) {
                // Also when it is a code already: MySQL lists "US" and "us" as one value.
                if ($code = Countries::codeFor($country)) {
                    $changed += DB::table('product_families')->where('product_family_country', $country)->update(['product_family_country' => $code]);
                }
            }

            if ($changed > 0) {
                // Same as CatalogCache::clear().
                DB::table('options')->updateOrInsert(['option_key' => 'cache_version'], ['option_value' => Str::random(16)]);
            }
        });
    }

    /**
     * Nothing to undo: the earlier version of the portal accepts codes too.
     */
    public function down(): void {}
};
