<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTasksTable extends Migration
{
    public function up()
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id('task_id');
            $table->string('task_type'); // 'material_request' or 'stock_opname'
            $table->string('related_id'); // material_request_id or store_location_id
            $table->string('priority')->default('medium'); // medium/high
            $table->string('title');
            $table->string('description')->nullable();
            $table->json('assigned_to'); // array of employee_id or position_id
            $table->boolean('is_done')->default(false);
            $table->timestamp('due_date')->nullable();
            $table->string('approval_step')->nullable(); // Tambah ini
            $table->string('area_id')->nullable(); // Tambah ini
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('tasks');
    }
}