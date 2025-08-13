<?php

namespace App\Http\Controllers\api;

use App\Models\Position;
use Illuminate\Http\Request;
use App\Models\PositionRoleTrans;
use App\Http\Controllers\Controller;
use App\Http\Resources\PositionResource;
use App\Models\User;

class PositionController extends Controller
{
    // Get all positions
    public function index()
    {
        $positions = Position::all();
        return PositionResource::collection($positions);
    }

    // Create new position
    public function store(Request $request)
    {
        $request->validate([
            'position_name' => 'required|string|max:255',
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,role_id'
        ]);

        $user = $request->user();

        $position = Position::create([
            'position_name' => $request->position_name,
            'isActive' => true,
            'created_by_user' => $user->employee_id,
        ]);

        // Buat relasi ke role
        foreach ($request->roles as $roleId) {
            PositionRoleTrans::create([
                'position_id' => $position->position_id,
                'role_id' => $roleId
            ]);
        }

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

        if ($request->has('position_name')) {
            $position->position_name = $request->position_name;
        }
        if ($request->has('isActive')) {
            $position->isActive = $request->isActive;
        }
        $position->updated_by_user = $user->employee_id;
        $position->updated_at = now();
        $position->save();

        // Update relasi ke role jika roles disediakan
        if ($request->has('roles')) {
            // Hapus relasi role yang lama
            $position->positionRoleTrans()->delete();

            // Buat relasi role yang baru
            foreach ($request->roles as $roleId) {
                PositionRoleTrans::create([
                    'position_id' => $position->position_id,
                    'role_id' => $roleId
                ]);
            }
        }

        // Load relasi untuk response
        $position->load('positionRoleTrans.role');

        return response()->json([
            'message' => 'Position successfully updated.',
            'data' => new PositionResource($position)
        ]);
    }

    // Delete position
    public function destroy($position_id)
    {
        $position = Position::findOrFail($position_id);

        // Hapus relasi role
        $position->positionRoleTrans()->delete();

        // Update semua user yang memiliki position ini
        $users = User::where('position_id', $position_id)->get();
        foreach ($users as $user) {
            $user->update([
                'position_id' => 'PST-001'
            ]);
        }

        // Hapus position
        $position->delete();

        return response()->json([
            'message' => 'Position deleted successfully',
            'affected_users_count' => $users->count()
        ]);
    }

    public function deactivate(Request $request, $position_id)
    {
        $user = $request->user();
        $position = Position::findOrFail($position_id);

        if ($user->position_id != 'PST-002') {
            return response()->json([
                'message' => 'Unauthorized'
            ]);
        }

        $position->update([
            'isActive' => false
        ]);

        return response()->json([
            'message' => 'This position deactivated.',
            'data' => new PositionResource($position)
        ]);
    }
}
