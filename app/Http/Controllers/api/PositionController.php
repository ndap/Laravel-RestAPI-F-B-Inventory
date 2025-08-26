<?php

namespace App\Http\Controllers\api;

use App\Models\Position;
use App\Models\Role;
use Illuminate\Http\Request;
use App\Models\PositionRoleTrans;
use App\Http\Controllers\Controller;
use App\Http\Resources\PositionResource;
use App\Models\User;

class PositionController extends Controller
{
    // Get all positions
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Position::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('position_id', 'like', '%' . $search . '%')
                    ->orWhere('position_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by position_id
        if ($request->has('position_id') && $request->position_id) {
            $query->where('position_id', $request->position_id);
        }

        // Filter by position_name
        if ($request->has('position_name') && $request->position_name) {
            $query->where('position_name', 'like', '%' . $request->position_name . '%');
        }

        // Filter by isActive status
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Filter by created by
        if ($request->has('created_by_user') && $request->created_by_user) {
            $query->where('created_by_user', $request->created_by_user);
        }

        // Filter by created date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'position_name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $positions = $query->paginate($perPage);

        // Check if user has permission to manage outlet and position access
        // $canManageOutletPosition = $user ? $user->canAction('manage_outlet_position_access') : false;

        return response()->json([
            'data' => PositionResource::collection($positions),
            'pagination' => [
                'current_page' => $positions->currentPage(),
                'last_page' => $positions->lastPage(),
                'per_page' => $positions->perPage(),
                'total' => $positions->total(),
            ]
            // 'can_manage_outlet_position' => $canManageOutletPosition,
            // 'position_disabled' => !$canManageOutletPosition
        ]);
    }

    // Create new position
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_position')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Additional check for position management permission
        // if (!$user->canAction('manage_outlet_position_access')) {
        //     return response()->json(['message' => 'Unauthorized - Only IT Head Office can manage positions'], 403);
        // }


        $request->validate([
            'position_name' => 'required|string|max:255',
            'roles' => 'array', // opsional, role yang ingin diaktifkan
            'roles.*' => 'exists:roles,role_id'
        ]);

        $user = $request->user();

        $position = Position::create([
            'position_name' => $request->position_name,
            'isActive' => true,
            'created_by_user' => $user->employee_id,
        ]);

        // Ambil semua role
        $allRoles = Role::all();

        // Insert semua role ke position_role_trans dengan is_allowed = false
        foreach ($allRoles as $role) {
            PositionRoleTrans::create([
                'position_id' => $position->position_id,
                'role_id' => $role->role_id,
                'is_allowed' => false,
            ]);
        }

        // Jika ada role yang ingin diaktifkan, update is_allowed = true
        if ($request->has('roles')) {
            PositionRoleTrans::where('position_id', $position->position_id)
                ->whereIn('role_id', $request->roles)
                ->update(['is_allowed' => true]);
        }

        $position->load('positionRoleTrans.role');

        return response()->json([
            'message' => 'Position successfully created.',
            'data' => new PositionResource($position)
        ]);
    }

    // Show single position
    public function show($position_id)
    {
        $position = Position::findOrFail($position_id);
        return response()->json(new PositionResource($position));
    }

    // Update position
    public function update(Request $request, $position_id)
    {
        $request->validate([
            'position_name' => 'sometimes|required|string|max:255',
            'isActive' => 'sometimes|boolean',
            'roles' => 'sometimes|array',
            'roles.*' => 'exists:roles,role_id'
        ]);

        $position = Position::findOrFail($position_id);
        $user = $request->user();
        if (!$user->canAction('edit_position')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($request->has('position_name')) {
            $position->position_name = $request->position_name;
        }
        if ($request->has('isActive')) {
            $position->isActive = $request->isActive;
        }
        $position->updated_by_user = $user->employee_id;
        $position->updated_at = now();
        $position->save();

        // Update is_allowed
        if ($request->has('roles')) {
            // Tambahkan role baru ke position_role_trans jika belum ada
            $existingRoleIds = PositionRoleTrans::where('position_id', $position->position_id)
                ->pluck('role_id')
                ->toArray();
            $allRoleIds = Role::pluck('role_id')->toArray();
            $missingRoleIds = array_diff($allRoleIds, $existingRoleIds);
            foreach ($missingRoleIds as $roleId) {
                PositionRoleTrans::create([
                    'position_id' => $position->position_id,
                    'role_id' => $roleId,
                    'is_allowed' => false,
                ]);
            }

            // Set semua is_allowed = false dulu
            PositionRoleTrans::where('position_id', $position->position_id)
                ->update(['is_allowed' => false]);
            // Set is_allowed = true untuk role yang dipilih
            PositionRoleTrans::where('position_id', $position->position_id)
                ->whereIn('role_id', $request->roles)
                ->update(['is_allowed' => true]);
        }

        $position->load('positionRoleTrans.role');

        return response()->json([
            'message' => 'Position successfully updated.',
            'data' => new PositionResource($position)
        ]);
    }

    // Delete position
    // public function destroy(Request $request, $position_id)
    // {
    //     $user = $request->user();
    //     if (!$user->canAction('delete_position')) {
    //         return response()->json(['message' => 'Unauthorized'], 403);
    //     }

    //     $position = Position::findOrFail($position_id);

    // Hapus relasi role
    // $position->positionRoleTrans()->delete();

    // Update semua user yang memiliki position ini
    // $users = User::where('position_id', $position_id)->get();
    // foreach ($users as $user) {
    //     $user->update([
    //         'position_id' => 'PST-001'
    //     ]);
    // }

    // Hapus position
    //     $position->delete();

    //     return response()->json([
    //         'message' => 'Position deleted successfully',
    //         'affected_users_count' => $users->count()
    //     ]);
    // }

    public function deactivate(Request $request, $position_id)
    {
        $user = $request->user();
        if (!$user->canAction('deactivate_position')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $position = Position::findOrFail($position_id);

        if ($position->isActive == false) {
            return response()->json([
                'message' => 'This position is already inactive.'
            ], 400);
        }

        $position->update([
            'isActive' => false
        ]);

        return response()->json([
            'message' => 'This position deactivated.',
            'data' => new PositionResource($position)
        ]);
    }

    public function positionActivate(Request $request, $position_id)
    {
        $user = $request->user();
        if (!$user->canAction('activate_position')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $position = Position::findOrFail($position_id);

        if ($position->isActive == true) {
            return response()->json([
                'message' => 'This position is already active.'
            ], 400);
        }

        $position->update([
            'isActive' => true
        ]);

        return response()->json([
            'message' => 'This position activated.',
            'data' => new PositionResource($position)
        ]);
    }
}
