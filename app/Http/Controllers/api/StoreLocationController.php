<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreLocationResource;
use App\Models\Area;
use App\Models\StoreLocation;
use Illuminate\Http\Request;

class StoreLocationController extends Controller
{
    public function index(Request $request)
    {
        $query = StoreLocation::with('area');

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('store_location_id', 'like', '%' . $search . '%')
                    ->orWhere('store_name', 'like', '%' . $search . '%')
                    ->orWhere('store_address', 'like', '%' . $search . '%')
                    ->orWhereHas('area', function ($areaQuery) use ($search) {
                        $areaQuery->where('area_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by store_location_id
        if ($request->has('store_location_id') && $request->store_location_id) {
            $query->where('store_location_id', $request->store_location_id);
        }

        // Filter by store_name
        if ($request->has('store_name') && $request->store_name) {
            $query->where('store_name', 'like', '%' . $request->store_name . '%');
        }

        // Filter by store_address
        if ($request->has('store_address') && $request->store_address) {
            $query->where('store_address', 'like', '%' . $request->store_address . '%');
        }

        // Filter by area_id
        if ($request->has('area_id') && $request->area_id) {
            $query->where('area_id', $request->area_id);
        }

        // Filter by isActive status
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'store_name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $storeLocations = $query->paginate($perPage);

        return response()->json([
            'data' => StoreLocationResource::collection($storeLocations),
            'pagination' => [
                'current_page' => $storeLocations->currentPage(),
                'last_page' => $storeLocations->lastPage(),
                'per_page' => $storeLocations->perPage(),
                'total' => $storeLocations->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_store_location')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'area_id' => 'required|string',
            'store_name' => 'required|string',
            'store_address' => 'required'
        ]);


        $area = Area::where('area_id', $request->area_id)->first();
        if (!$area) {
            return response()->json([
                'message' => "Area not found: {$request->area_id}"
            ], 400);
        }

        $storeLocation = StoreLocation::create([
            'area_id' => $request->area_id,
            'store_name' => $request->store_name,
            'store_address' => $request->store_address,
            'isActive' => true
        ]);

        return response()->json([
            'message' => 'Successfully created store location.',
            'data' => new StoreLocationResource($storeLocation->load('area'))
        ]);
    }

    public function show($store_location_id)
    {
        $storeLocation = StoreLocation::with('area')->findOrFail($store_location_id);
        return new StoreLocationResource($storeLocation);
    }

    public function update(Request $request, $store_location_id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_store_location')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'area_id' => 'required|string',
            'store_name' => 'required|string',
            'store_address' => 'required'
        ]);


        $area = Area::where('area_id', $request->area_id)->first();
        if (!$area) {
            return response()->json([
                'message' => "Area not found: {$request->area_id}"
            ], 400);
        }

        $storeLocation = StoreLocation::findOrFail($store_location_id);
        $storeLocation->update([
            'area_id' => $request->area_id,
            'store_name' => $request->store_name,
            'store_address' => $request->store_address,
            'updated_at' => now()
        ]);

        return response()->json([
            'message' => 'Successfully updated store location.',
            'data' => new StoreLocationResource($storeLocation)
        ]);
    }

    public function deactivate(Request $request, $store_location_id)
    {
        $user = $request->user();
        if (!$user->canAction('deactivate_store_location')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $storeLocation = StoreLocation::findOrFail($store_location_id);

        if ($storeLocation->isActive == false) {
            return response()->json([
                'message' => 'This store location already inActive.'
            ]);
        }

        $storeLocation->update([
            'isActive' => false
        ]);

        return response()->json([
            'message' => 'This store location deactivated.',
            'data' => new StoreLocationResource($storeLocation)
        ]);
    }

    public function storeLocationActivate(Request $request, $store_location_id)
    {
        $user = $request->user();
        if (!$user->canAction('activate_store_location')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $storeLocation = StoreLocation::findOrFail($store_location_id);

        if ($storeLocation->isActive == true) {
            return response()->json([
                'message' => 'This store location already Active.'
            ]);
        }

        $storeLocation->update([
            'isActive' => true
        ]);

        return response()->json([
            'message' => 'This store location activated.',
            'data' => new StoreLocationResource($storeLocation)
        ]);
    }
}
