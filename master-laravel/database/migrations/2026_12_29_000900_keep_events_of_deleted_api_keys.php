<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An event now belongs to the website and has its own copy of the label and key start,
 * so it stays when the key is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_key_events', function (Blueprint $table): void {
            $table->foreignId('api_client_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('key_label', 100)->nullable()->after('api_key_id')->comment('Kept when the key is renamed or deleted');
            $table->string('key_start', 20)->default('')->after('key_label')->comment('Kept when the key is deleted');
        });

        foreach (['api_client_id' => 'api_client_id', 'key_label' => 'label', 'key_start' => 'key_start'] as $column => $source) {
            DB::table('api_key_events')->update([
                $column => DB::table('api_keys')->select($source)->whereColumn('api_keys.id', 'api_key_events.api_key_id'),
            ]);
        }

        Schema::table('api_key_events', function (Blueprint $table): void {
            $table->dropForeign(['api_key_id']);
        });
        Schema::table('api_key_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('api_client_id')->nullable(false)->change();
            $table->unsignedBigInteger('api_key_id')->nullable()->change();
            $table->foreign('api_key_id')->references('id')->on('api_keys')->nullOnDelete();
        });
    }

    /**
     * Events of deleted keys are lost, because the earlier table cannot hold them.
     */
    public function down(): void
    {
        DB::table('api_key_events')->whereNull('api_key_id')->delete();

        Schema::table('api_key_events', function (Blueprint $table): void {
            $table->dropForeign(['api_key_id']);
            $table->dropForeign(['api_client_id']);
        });
        Schema::table('api_key_events', function (Blueprint $table): void {
            $table->dropColumn(['api_client_id', 'key_label', 'key_start']);
            $table->unsignedBigInteger('api_key_id')->nullable(false)->change();
            $table->foreign('api_key_id')->references('id')->on('api_keys')->cascadeOnDelete();
        });
    }
};
