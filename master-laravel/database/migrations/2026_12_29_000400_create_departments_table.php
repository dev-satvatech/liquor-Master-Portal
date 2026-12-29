<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id('department_id');
            $table->string('department_slug')->unique();
            $table->string('department_key')->nullable()->index();
            $table->string('department_name');
            $table->string('department_short_description', 500)->nullable();
            $table->text('department_description')->nullable();
            $table->unsignedSmallInteger('department_sort_order')->default(0);
            $table->boolean('department_is_active')->default(true);
            $table->timestamp('department_created_at')->nullable();
            $table->timestamp('department_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
