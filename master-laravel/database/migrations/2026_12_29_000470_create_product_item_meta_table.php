<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite (tests) has neither this collation nor ALTER TABLE ... ADD CONSTRAINT.
        $isMySql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        Schema::create('product_item_meta', function (Blueprint $table) use ($isMySql): void {
            $table->id('product_item_meta_id');
            $table->foreignId('product_item_id')->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->string('product_item_meta_key', 100);
            $value = $table->longText('product_item_meta_value')->nullable();

            if ($isMySql) {
                $value->charset('utf8mb4')->collation('utf8mb4_bin');
            }

            // Not unique: a key can repeat, for example two "flavor" values.
            $table->index(['product_item_id', 'product_item_meta_key']);
            $table->index('product_item_meta_key');
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE '.DB::getTablePrefix().'product_item_meta ADD CONSTRAINT product_item_meta_value_json CHECK (JSON_VALID(product_item_meta_value))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_item_meta');
    }
};
