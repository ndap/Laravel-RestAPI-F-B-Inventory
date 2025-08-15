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
        Schema::create('dir_attach_trans', function (Blueprint $table) {
            $table->string('dir_attach_trans_id')->primary()->unique();
            $table->string('direct_purchase_id');
            $table->string('attachment_id');
            $table->timestamps();

            $table->foreign('direct_purchase_id')->references('direct_purchase_id')->on('direct_purchases');
            $table->foreign('attachment_id')->references('attachment_id')->on('attachments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dir_attach_trans');
    }
};
