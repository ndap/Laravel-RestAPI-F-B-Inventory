<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AreaResource;
use App\Models\Area;
use App\Models\StoreLocation;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function index(Request $request)
    {
        $query = Area::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('area_id', 'like', '%' . $search . '%')
                    ->orWhere('area_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by area_id
        if ($request->has('area_id') && $request->area_id) {
            $query->where('area_id', $request->area_id);
        }

        // Filter by area_name
        if ($request->has('area_name') && $request->area_name) {
            $query->where('area_name', 'like', '%' . $request->area_name . '%');
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'area_name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $areas = $query->paginate($perPage);

        return response()->json([
            'data' => AreaResource::collection($areas),
            'pagination' => [
                'current_page' => $areas->currentPage(),
                'last_page' => $areas->lastPage(),
                'per_page' => $areas->perPage(),
                'total' => $areas->total(),
            ]
        ]);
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
            'isActive' => true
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

    // public function destroy() {}

    public function deactivate(Request $request, $area_id)
    {
        $user = $request->user();
        if (!$user->canAction('deactivate_area')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $area = Area::findOrFail($area_id);

        if ($area->isActive == false) {
            return response()->json([
                'message' => 'This area is already inactive.'
            ], 400);
        }

        $area->update([
            'isActive' => false
        ]);

        $storeLocation = StoreLocation::where('area_id', $area_id)->get();
        foreach ($storeLocation as $store) {
            $store->update([
                'isActive' => false
            ]);
        }

        return response()->json([
            'message' => 'Area successfully deactivated.',
            'data' => new AreaResource($area)
        ]);
    }

    public function areaActivate(Request $request, $area_id)
    {
        $user = $request->user();
        if (!$user->canAction('activate_area')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $area = Area::findOrFail($area_id);

        if ($area->isActive == true) {
            return response()->json([
                'message' => 'This area is already active.'
            ], 400);
        }

        $area->update([
            'isActive' => true
        ]);

        $storeLocation = StoreLocation::where('area_id', $area_id)->get();
        foreach ($storeLocation as $store) {
            $store->update([
                'isActive' => true
            ]);
        }

        return response()->json([
            'message' => 'Area successfully activated.',
            'data' => new AreaResource($area)
        ]);
    }
}
