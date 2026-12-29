<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_items', function (Blueprint $table): void {
            $table->id('product_item_id');
            $table->foreignId('product_family_id')->constrained('product_families', 'product_family_id')->restrictOnDelete();
            $table->string('product_item_gtin', 14)->nullable()->unique();
            $table->string('product_item_web_title')->nullable();
            $table->decimal('product_item_volume', 10, 2)->nullable();
            $table->string('product_item_volume_unit', 5)->nullable();
            $table->decimal('product_item_single_volume', 10, 2)->nullable();
            $table->string('product_item_single_volume_unit', 5)->nullable();
            $table->unsignedSmallInteger('product_item_pack_count')->default(1);
            $table->string('product_item_pack_note', 100)->nullable();
            $table->string('product_item_container', 30)->nullable();
            $table->decimal('product_item_abv', 5, 2)->nullable();
            $table->decimal('product_item_ibu', 5, 1)->nullable();
            $table->decimal('product_item_thc_mg', 7, 2)->nullable();
            $table->string('product_item_country', 100)->nullable();
            $table->string('product_item_state', 100)->nullable();
            $table->string('product_item_region', 100)->nullable();
            $table->string('product_item_varietal', 100)->nullable();
            $table->string('product_item_style', 100)->nullable();
            $table->string('product_item_origin', 100)->nullable();
            $table->string('product_item_brewery', 100)->nullable();
            $table->string('product_item_subtype', 100)->nullable();
            $table->unsignedSmallInteger('product_item_age_years')->nullable();
            $table->string('product_item_status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('product_item_sort_order')->default(0);
            $table->timestamp('product_item_created_at')->nullable();
            $table->timestamp('product_item_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_items');
    }
};
