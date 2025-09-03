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
        Schema::create('item_uom_type_trans', function (Blueprint $table) {
            $table->string('iut_trans_id')->primary()->unique();
            $table->string('uom_id');
            $table->string('item_id');
            $table->string('transaction_type_id');
            $table->boolean('isActive')->default(true);
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();

            $table->foreign('uom_id')->references('uom_id')->on('uom_s');
            $table->foreign('item_id')->references('item_id')->on('items');
            $table->foreign('transaction_type_id')->references('transaction_type_id')->on('transaction_types');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_uom_type_trans');
    }
};
