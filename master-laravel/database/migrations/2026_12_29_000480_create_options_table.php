<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('options', function (Blueprint $table): void {
            $table->id('option_id');
            $table->string('option_key', 191)->unique();
            $table->longText('option_value')->nullable();
            $table->timestamp('option_created_at')->nullable();
            $table->timestamp('option_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
