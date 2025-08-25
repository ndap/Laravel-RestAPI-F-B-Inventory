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
        Schema::create('grpo_details', function (Blueprint $table) {
            $table->string('grpo_detail_id')->primary()->unique();
            $table->string('grpo_id');
            $table->string('item_id');
            $table->integer('remaining_qty');
            $table->integer('quantity');
            $table->string('UoM');

            $table->foreign('grpo_id')->references('grpo_id')->on('grpo_s');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grpo_details');
    }
};
