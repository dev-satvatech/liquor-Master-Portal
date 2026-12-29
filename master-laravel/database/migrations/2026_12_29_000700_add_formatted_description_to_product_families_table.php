<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Empty means that the description has no formatting. The plain text stays in product_family_description.
     */
    public function up(): void
    {
        Schema::table('product_families', function (Blueprint $table): void {
            $table->mediumText('product_family_description_html')->nullable()->after('product_family_description');
        });
    }

    public function down(): void
    {
        Schema::table('product_families', function (Blueprint $table): void {
            $table->dropColumn('product_family_description_html');
        });
    }
};
