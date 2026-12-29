<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $table->text('key_encrypted')->nullable()->after('key_hash')
                ->comment('The key, encrypted with APP_KEY, only to show it in the portal; null for cancelled keys and keys from before this column');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $table->dropColumn('key_encrypted');
        });
    }
};
