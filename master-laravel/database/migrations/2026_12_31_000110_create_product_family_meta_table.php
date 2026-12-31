<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 2 of 3: the table that replaces product_item_meta, and the archive for
 * whatever a family cannot hold when its items had different details.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (tests) has neither this collation nor ALTER TABLE ... ADD CONSTRAINT.
        $isMySql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        // Left over when an earlier run stopped halfway. MySQL does not undo a created table.
        $this->down();

        Schema::create('product_family_meta', function (Blueprint $table) use ($isMySql): void {
            $table->id('product_family_meta_id');
            $table->foreignId('product_family_id')->constrained('product_families', 'product_family_id')->cascadeOnDelete();
            $table->string('product_family_meta_key', 100);
            $value = $table->longText('product_family_meta_value')->nullable();

            if ($isMySql) {
                $value->charset('utf8mb4')->collation('utf8mb4_bin');
            }

            // Not unique: a key can repeat, for example two "flavor" values.
            // A name of its own, because the default one is too long for MySQL.
            $table->index(['product_family_id', 'product_family_meta_key'], 'product_family_meta_family_id_key_index');
            $table->index('product_family_meta_key');
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE '.DB::getTablePrefix().'product_family_meta ADD CONSTRAINT product_family_meta_value_json CHECK (JSON_VALID(product_family_meta_value))');
        }

        // No foreign keys: a row stays when its item or family is deleted.
        Schema::create('product_item_details_archive', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_item_id')->primary();
            $table->unsignedBigInteger('product_family_id')->index();
            $table->longText('product_item_details');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_item_details_archive');
        Schema::dropIfExists('product_family_meta');
    }
};
