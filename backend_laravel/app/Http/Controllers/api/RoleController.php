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
    public function index()
    {
        $role = Role::all();

        return response()->json([
            'data' => $role
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'role_name' => 'required|string',
        ]);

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

        $role = Role::where('role_id', $role_id)->firstOrFail();

        $role->update([
            'role_name' => $request->role_name
        ]);

        return response()->json([
            'message' => 'This role successfully updated.',
            'data' => $role
        ]);
    }

    public function destroy($role_id)
    {
        $role = Role::where('role_id', $role_id)->firstOrFail();
        $role-> PositionRoleTrans()->delete();
        $role->delete();

        return response()->json([
            'message' => 'This role successfully deleted'
        ]);
    }
}
