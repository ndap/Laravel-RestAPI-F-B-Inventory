<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Role;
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

    public function create(Request $request)
    {
        $request->validate([
            'role_name' => 'required|string'
        ]);

        DB::beginTransaction();
        try {
            $role = Role::create([
                'role_name' => $request->role_name
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Role successfully created.',
                'data' => $role
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Failed to create material request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $role = Role::all()->findOrFail($id);

        return response()->json([
            'data' => $role
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'role_name' => 'required|string'
        ]);

        $role = Role::all()->findOrFail($id);

        $role->update([
            'role_name' => $request->role_name
        ]);

        return response()->json([
            'message' => 'This role successfully updated.',
            'data' => $role
        ]);
    }

    public function delete($id)
    {
        $role = Role::all()->findOrFail($id);

        $role->delete();

        return response()->json([
            'message' => 'This role successfully deleted'
        ]);
    }
}
