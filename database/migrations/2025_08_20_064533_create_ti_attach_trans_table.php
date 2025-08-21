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
        Schema::create('ti_attach_trans', function (Blueprint $table) {
            $table->string('ti_attach_trans_id')->primary()->unique();
            $table->string('transfer_in_id');
            $table->string('attachment_id');

            $table->foreign('transfer_in_id')->references('transfer_in_id')->on('transfer_ins');
            $table->foreign('attachment_id')->references('attachment_id')->on('attachments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ti_attach_trans');
    }
};
