<?php
namespace App\Http\Controllers\api;

use App\Models\Task;
use App\Models\MaterialRequest;
use App\Models\StockOpname;
use App\Models\StoreLocation;
use App\Models\User;
use App\Models\Position;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use Carbon\Carbon;

class TaskController extends Controller
{
    // List all tasks for current user
    public function index(Request $request)
    {
        $user = $request->user();

        // Ambil semua task yang assigned ke user (baik by employee_id maupun position_id)
        $tasks = Task::where(function ($query) use ($user) {
            $query->whereJsonContains('assigned_to', $user->employee_id);

            // Jika user punya position_id, cek juga
            if ($user->position_id) {
                $query->orWhereJsonContains('assigned_to', $user->position_id);
            }
        })
        ->where('is_done', false)
        ->get();

        // Update priority if needed (for overdue)
        foreach ($tasks as $task) {
            if ($task->due_date && now()->gt($task->due_date) && $task->priority !== 'high') {
                $task->priority = 'high';
                $task->save();
            }
        }

        return TaskResource::collection($tasks);
    }

    // Generate tasks for Material Request (called after create/update)
    public static function createMaterialRequestTask(MaterialRequest $mr)
    {
        $areaManagerPosition = Position::where('position_name', 'Area Manager')->first();
        if (!$areaManagerPosition) return;

        // Perbaiki pengecekan status
        if (!str_starts_with(strtolower($mr->status), 'approved')) {
            Task::updateOrCreate(
                [
                    'task_type' => 'material_request',
                    'related_id' => $mr->material_request_id,
                ],
                [
                    'priority' => now()->gt($mr->due_date) ? 'high' : 'medium',
                    'title' => 'Approval Material Request',
                    'description' => 'Approve Material Request ' . $mr->material_request_id,
                    'assigned_to' => [$areaManagerPosition->position_id],
                    'due_date' => $mr->due_date,
                    'is_done' => false,
                ]
            );
        } else {
            // Hapus task jika status sudah approved (apapun variannya)
            Task::where('task_type', 'material_request')
                ->where('related_id', $mr->material_request_id)
                ->delete();
        }
    }

    // Generate tasks for Stock Opname (run daily via scheduler or after create)
    public static function createStockOpnameTasks()
    {
        $storeLocations = StoreLocation::all();
        foreach ($storeLocations as $store) {
            // Cek terakhir stock opname
            $lastOpname = StockOpname::where('store_location_by_id', $store->store_location_id)
                ->orderBy('stock_opname_date', 'desc')->first();

            $lastDate = $lastOpname ? Carbon::parse($lastOpname->stock_opname_date) : null;
            $daysSince = $lastDate ? $lastDate->diffInDays(now()) : 31;

            if ($daysSince >= 30) {
                // Assign ke semua user di store location ini
                $userIds = User::where('store_location_id', $store->store_location_id)->pluck('employee_id')->toArray();
                Task::updateOrCreate(
                    [
                        'task_type' => 'stock_opname',
                        'related_id' => $store->store_location_id,
                    ],
                    [
                        'priority' => $daysSince > 30 ? 'high' : 'medium',
                        'title' => 'Stock Opname Reminder',
                        'description' => 'Create Stock Opname for ' . $store->store_name,
                        'assigned_to' => $userIds,
                        'due_date' => $lastDate ? $lastDate->addDays(30) : now(),
                        'is_done' => false,
                    ]
                );
            } else {
                // Remove task jika sudah create stock opname
                Task::where('task_type', 'stock_opname')
                    ->where('related_id', $store->store_location_id)
                    ->delete();
            }
        }
    }

    // Mark task as done (optional, for manual completion)
    public function complete(Request $request, $task_id)
    {
        $task = Task::findOrFail($task_id);
        $task->is_done = true;
        $task->save();
        return new TaskResource($task);
    }
}