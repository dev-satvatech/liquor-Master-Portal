<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['requests_per_minute', 'requests_per_hour', 'requests_per_day', 'timeout_seconds', 'max_payload_kb'];

    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $after = 'key_encrypted';

            foreach (self::COLUMNS as $column) {
                $table->unsignedInteger($column)->nullable()->after($after)->comment('Custom limit of this key; null uses the default from the options table');
                $after = $column;
            }
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table): void {
            $table->dropColumn(self::COLUMNS);
        });
    }
};
