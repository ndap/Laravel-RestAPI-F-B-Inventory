<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'uom_id')) {
                $table->string('uom_id')->nullable()->after('item_name');
                $table->index('uom_id');
            }
        });

        // Add FK constraint separately to avoid issues if column already exists
        Schema::table('items', function (Blueprint $table) {
            // MySQL requires matching types; uom_s.uom_id is string, so we add a manual FK
            try {
                $table->foreign('uom_id')->references('uom_id')->on('uom_s')->nullOnDelete();
            } catch (\Throwable $e) {
                // Ignore if FK already exists
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            try {
                $table->dropForeign(['uom_id']);
            } catch (\Throwable $e) {
                // ignore
            }
            if (Schema::hasColumn('items', 'uom_id')) {
                $table->dropColumn('uom_id');
            }
        });
    }
};
