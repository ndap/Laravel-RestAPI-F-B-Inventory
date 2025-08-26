<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\PositionRoleTrans;
use App\Models\Role;
use App\Models\RoleAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $query = Role::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('role_id', 'like', '%' . $search . '%')
                    ->orWhere('role_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by role_id
        if ($request->has('role_id') && $request->role_id) {
            $query->where('role_id', $request->role_id);
        }

        // Filter by role_name
        if ($request->has('role_name') && $request->role_name) {
            $query->where('role_name', 'like', '%' . $request->role_name . '%');
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'role_name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $role = $query->paginate($perPage);

        $jumlah = $query->count();

        return response()->json([
            'data' => $role,
            'pagination' => [
                'current_page' => $role->currentPage(),
                'last_page' => $role->lastPage(),
                'per_page' => $role->perPage(),
                'total' => $role->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'role_name' => 'required|string',
        ]);

        $user = $request->user();
        if (!$user->canAction('create_role')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            $role = Role::create([
                'role_name' => $request->role_name
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Role successfully created.',
                'data' => $role,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Failed to create role',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($role_id)
    {
        $role = Role::where('role_id', $role_id)->firstOrFail();

        return response()->json([
            'data' => $role
        ]);
    }

    public function update(Request $request, $role_id)
    {
        $request->validate([
            'role_name' => 'required|string'
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_role')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $role = Role::where('role_id', $role_id)->firstOrFail();

        $role->update([
            'role_name' => $request->role_name
        ]);

        return response()->json([
            'message' => 'This role successfully updated.',
            'data' => $role
        ]);
    }

    public function destroy(Request $request, $role_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_role')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $role = Role::where('role_id', $role_id)->firstOrFail();
        $role->PositionRoleTrans()->delete();
        $role->delete();

        return response()->json([
            'message' => 'This role successfully deleted'
        ]);
    }
}
