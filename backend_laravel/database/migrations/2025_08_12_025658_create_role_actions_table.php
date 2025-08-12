<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoleActionsTable extends Migration
{
    public function up()
    {
        Schema::create('role_actions', function (Blueprint $table) {
            $table->id();
            $table->string('action_name')->unique(); // contoh: approve_user
        });
    }

    public function down()
    {
        Schema::dropIfExists('role_actions');
    }
}