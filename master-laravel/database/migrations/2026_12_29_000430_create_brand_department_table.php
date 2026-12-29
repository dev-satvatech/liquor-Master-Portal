<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_department', function (Blueprint $table): void {
            $table->foreignId('brand_id')->constrained('brands', 'brand_id')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments', 'department_id')->cascadeOnDelete();

            $table->primary(['brand_id', 'department_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_department');
    }
};
