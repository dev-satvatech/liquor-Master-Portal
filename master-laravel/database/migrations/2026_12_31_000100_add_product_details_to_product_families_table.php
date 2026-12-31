<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 of 3 of moving the product details from the items to their families.
 * This only adds columns, so it can be undone without losing anything.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_families', function (Blueprint $table): void {
            $table->decimal('product_family_abv', 5, 2)->nullable()->after('product_family_tasting_notes');
            $table->decimal('product_family_ibu', 5, 1)->nullable()->after('product_family_abv');
            $table->decimal('product_family_thc_mg', 7, 2)->nullable()->after('product_family_ibu');
            $table->string('product_family_country', 100)->nullable()->after('product_family_thc_mg');
            $table->string('product_family_state', 100)->nullable()->after('product_family_country');
            $table->string('product_family_region', 100)->nullable()->after('product_family_state');
            $table->string('product_family_varietal', 100)->nullable()->after('product_family_region');
            $table->string('product_family_style', 100)->nullable()->after('product_family_varietal');
            $table->string('product_family_origin', 100)->nullable()->after('product_family_style');
            $table->string('product_family_brewery', 100)->nullable()->after('product_family_origin');
            $table->string('product_family_subtype', 100)->nullable()->after('product_family_brewery');
            $table->unsignedSmallInteger('product_family_age_years')->nullable()->after('product_family_subtype');
            // Items never had this column, so it starts empty. Nothing uses it yet.
            $table->json('product_family_locked_fields')->nullable()->after('product_family_age_years');
        });
    }

    public function down(): void
    {
        Schema::table('product_families', function (Blueprint $table): void {
            $table->dropColumn(array_map(fn (string $field): string => "product_family_{$field}", [
                'abv', 'ibu', 'thc_mg', 'country', 'state', 'region', 'varietal', 'style', 'origin', 'brewery', 'subtype', 'age_years', 'locked_fields',
            ]));
        });
    }
};
