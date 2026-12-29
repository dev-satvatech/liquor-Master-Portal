<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id('category_id');
            $table->foreignId('department_id')->constrained('departments', 'department_id')->restrictOnDelete();
            $table->foreignId('parent_category_id')->nullable()->constrained('categories', 'category_id')->restrictOnDelete();
            $table->string('category_name');
            $table->string('category_slug')->index();
            $table->string('category_key')->nullable()->index();
            $table->string('category_path')->comment('Slugs from the top category down, such as whiskey/bourbon');
            $table->unsignedSmallInteger('category_sort_order')->default(0);
            $table->boolean('category_is_active')->default(true);
            $table->string('category_short_description', 500)->nullable();
            $table->text('category_description')->nullable();
            $table->timestamp('category_created_at')->nullable();
            $table->timestamp('category_updated_at')->nullable();

            // The same slug may appear under different parents, so the full path is what must be unique.
            $table->unique(['department_id', 'category_path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
