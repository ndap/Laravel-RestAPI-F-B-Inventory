<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    // Get all positions
    public function index()
    {
        return response()->json(Position::all());
    }

    // Create new position
    public function store(Request $request)
    {
        $request->validate([
            'position_name' => 'required|string|max:255',
        ]);

        $user = $request->user();

        $position = Position::create([
            'position_name' => $request->position_name,
            'isActive' => true,
            'created_by_user' => $user->id,
            'created_at' => now(),
            'updated_by_user' => $user->id,
            'updated_at' => now(),
        ]);

        return response()->json($position, 201);
    }

    // Show single position
    public function show($id)
    {
        $position = Position::findOrFail($id);
        return response()->json($position);
    }

    // Update position
    public function update(Request $request, $id)
    {
        $request->validate([
            'position_name' => 'sometimes|required|string|max:255',
            'isActive' => 'sometimes|boolean',
        ]);

        $position = Position::findOrFail($id);
        $user = $request->user();

        if ($request->has('position_name')) {
            $position->position_name = $request->position_name;
        }
        if ($request->has('isActive')) {
            $position->isActive = $request->isActive;
        }
        $position->updated_by_user = $user->id;
        $position->updated_at = now();
        $position->save();

        return response()->json($position);
    }

    // Delete position
    public function destroy($id)
    {
        $position = Position::findOrFail($id);
        $position->delete();

        return response()->json(['message' => 'Position deleted']);
    }
}