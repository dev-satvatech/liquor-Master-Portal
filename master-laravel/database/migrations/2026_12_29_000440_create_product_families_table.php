<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_families', function (Blueprint $table): void {
            $table->id('product_family_id');
            $table->foreignId('department_id')->constrained('departments', 'department_id')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands', 'brand_id')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories', 'category_id')->restrictOnDelete();
            $table->string('product_family_name');
            $table->string('product_family_slug')->unique();
            $table->text('product_family_description')->nullable();
            $table->text('product_family_tasting_notes')->nullable();
            $table->string('product_family_status', 20)->default('draft')->index();
            $table->timestamp('product_family_created_at')->nullable();
            $table->timestamp('product_family_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_families');
    }
};
