<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AreaResource;
use App\Models\Area;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function index()
    {
        $areas = Area::all();
        return AreaResource::collection($areas);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_area')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'area_name' => 'required|string'
        ]);


        $area = Area::create([
            'area_name' => $request->area_name,
        ]);

        return response()->json([
            'message' => 'Successfully created area.',
            'data' => new AreaResource($area)
        ]);
    }

    public function show($area_id)
    {
        $area = Area::findOrFail($area_id);
        return new AreaResource($area);
    }

    public function update(Request $request, $area_id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_area')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'area_name' => 'required|string'
        ]);


        $area = Area::findOrFail($area_id);
        $area->update([
            'area_name' => $request->area_name
        ]);

        return response()->json([
            'message' => 'Successfully updated area.',
            'data' => new AreaResource($area)
        ]);
    }

    public function destroy() {}
}
