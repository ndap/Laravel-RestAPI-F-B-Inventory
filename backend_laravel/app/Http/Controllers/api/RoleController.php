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
            'actions' => 'required|array', 
            'actions.*.action_name' => 'required|string',
            'actions.*.is_allowed' => 'required|boolean',
        ]);

        DB::beginTransaction();
        try {
            $role = Role::create([
                'role_name' => $request->role_name
            ]);

            foreach ($request->actions as $action) {
                // Cari atau buat action
                $roleAction = RoleAction::firstOrCreate([
                    'action_name' => $action['action_name']
                ]);
                // Attach ke role
                $role->actions()->attach($roleAction->id, ['is_allowed' => $action['is_allowed']]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Role successfully created.',
                'data' => $role->load('actions')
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

    public function getAction()
    {
        $actions = RoleAction::all();

        return response()->json([
            'data' => $actions
        ]);
    }
}
