<?php
namespace App\Http\Controllers\api;

use App\Models\Position;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use Carbon\Carbon;

class TaskController extends Controller
{
    // List all approval tasks for current user (filtered by area)
    public function index(Request $request)
    {
        $user = $request->user();

        $tasks = Task::whereJsonContains('assigned_to', $user->employee_id)
            ->where('area_id', $user->area_id)
            ->where('is_done', false)
            ->get();

        // Update priority (medium: 2 hari sebelum due_date, expired: lewat due_date)
        foreach ($tasks as $task) {
            if ($task->due_date) {
                if (now()->gt(Carbon::parse($task->due_date))) {
                    $task->priority = 'expired';
                    $task->save();
                } elseif (now()->diffInDays(Carbon::parse($task->due_date), false) <= 2) {
                    $task->priority = 'medium';
                    $task->save();
                }
            }
        }

        return TaskResource::collection($tasks);
    }

    // Mark task as done (called after approval)
    public function complete(Request $request, $task_id)
    {
        $task = Task::findOrFail($task_id);
        $task->is_done = true;
        $task->save();
        return new TaskResource($task);
    }

    // Fungsi static untuk generate task approval (dipanggil dari modul approval)
    public static function createApprovalTask($model, $approvalStep, $due_date = null, $createdBy = null)
    {
        // Ambil area_id dari user pembuat, fallback ke store location, lalu fallback ke area pada store location
        $area_id = null;
        if ($createdBy) {
            $area_id = $createdBy->area_id;
            if (!$area_id && $createdBy->storeLocation) {
                $area_id = $createdBy->storeLocation->area_id;
            }
            // Fallback terakhir: cek relasi area pada storeLocation jika ada
            if (!$area_id && $createdBy->storeLocation && $createdBy->storeLocation->area) {
                $area_id = $createdBy->storeLocation->area->area_id;
            }
        }

        if (!$area_id) return;

        $position = Position::where('position_name', $approvalStep)->first();
        if (!$position) return;

        $users = User::where('position_id', $position->position_id)
            ->where('area_id', $area_id)
            ->pluck('employee_id')
            ->toArray();

        if (empty($users)) return;

        $priority = 'medium';
        if ($due_date) {
            if (now()->gt(Carbon::parse($due_date))) {
                $priority = 'expired';
            } elseif (now()->diffInDays(Carbon::parse($due_date), false) <= 2) {
                $priority = 'medium';
            }
        }

        Task::updateOrCreate(
            [
                'task_type' => strtolower(class_basename($model)),
                'related_id' => $model->getKey(),
                'approval_step' => $approvalStep,
            ],
            [
                'title' => 'Approval ' . class_basename($model),
                'description' => 'Approval needed for ' . class_basename($model) . ' #' . $model->getKey(),
                'assigned_to' => $users,
                'area_id' => $area_id,
                'due_date' => $due_date,
                'priority' => $priority,
                'is_done' => false,
                'approval_step' => $approvalStep,
            ]
        );
    }

    // Hapus task approval jika sudah selesai
    public static function removeApprovalTask($model, $approvalStep)
    {
        Task::where('task_type', strtolower(class_basename($model)))
            ->where('related_id', $model->getKey())
            ->where('approval_step', $approvalStep)
            ->delete();
    }
}