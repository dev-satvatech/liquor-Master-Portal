<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_barcodes', function (Blueprint $table): void {
            $table->id('product_barcode_id');
            $table->foreignId('product_item_id')->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->string('product_barcode_code_raw', 32)->index();
            $table->string('product_barcode_gtin14', 14)->nullable()->unique();
            $table->string('product_barcode_kind', 20)->default('unit');
            $table->string('product_barcode_source', 30)->default('bottlepos');
            $table->timestamp('product_barcode_created_at')->nullable();
            $table->timestamp('product_barcode_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_barcodes');
    }
};
