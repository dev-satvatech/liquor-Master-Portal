<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table): void {
            $table->id('brand_id');
            $table->string('brand_name');
            $table->string('brand_slug')->unique();
            $table->boolean('brand_is_active')->default(true);
            $table->unsignedSmallInteger('brand_since')->nullable()->comment('Year founded');
            $table->string('brand_website')->nullable();
            $table->string('brand_short_description', 500)->nullable();
            $table->text('brand_description')->nullable();
            $table->string('brand_logo_img')->nullable();
            $table->text('brand_license')->nullable();
            $table->timestamp('brand_created_at')->nullable();
            $table->timestamp('brand_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
