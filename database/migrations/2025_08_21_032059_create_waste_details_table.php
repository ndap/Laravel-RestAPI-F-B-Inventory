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
        Schema::create('waste_details', function (Blueprint $table) {
            $table->string('waste_detail_id')->primary()->unique();
            $table->string('waste_id');
            $table->string('item_id');
            $table->string('quantity');
            $table->string('waste_reason_id');

            $table->foreign('waste_id')->references('waste_id')->on('wastes');
            $table->foreign('item_id')->references('item_id')->on('items');
            $table->foreign('waste_reason_id')->references('waste_reason_id')->on('waste_reasons');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waste_details');
    }
};
