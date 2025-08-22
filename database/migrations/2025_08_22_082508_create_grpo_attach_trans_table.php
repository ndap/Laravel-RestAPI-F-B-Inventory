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
        Schema::create('grpo_attach_trans', function (Blueprint $table) {
            $table->string('grpo_attach_trans_id')->primary()->unique();
            $table->string('grpo_id');
            $table->string('attachment_id');

            $table->foreign('grpo_id')->references('grpo_id')->on('grpo_s');
            $table->foreign('attachment_id')->references('attachment_id')->on('attachments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grpo_attach_trans');
    }
};
