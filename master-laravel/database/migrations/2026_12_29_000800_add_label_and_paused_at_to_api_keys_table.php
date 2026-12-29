<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $table->string('label', 100)->nullable()->after('api_client_id')->index()->comment('What the key is for; null for keys from before labels');
            $table->timestamp('paused_at')->nullable()->after('last_used_at')->comment('Set while the key is paused');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $table->dropIndex(['label']);
            $table->dropColumn(['label', 'paused_at']);
        });
    }
};
