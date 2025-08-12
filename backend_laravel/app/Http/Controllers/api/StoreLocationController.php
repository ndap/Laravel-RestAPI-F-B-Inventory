<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreLocationResource;
use App\Models\Area;
use App\Models\StoreLocation;
use Illuminate\Http\Request;

class StoreLocationController extends Controller
{
    public function index()
    {
        $storeLocations = StoreLocation::with('area')->get();
        return StoreLocationResource::collection($storeLocations);
    }

    public function store(Request $request)
    {
        $request->validate([
            'area_id' => 'required|string',
            'store_name' => 'required|string',
            'store_address' => 'required'
        ]);

        $user = $request->user();
        if ($user->position_id != 'PST-002') {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 401);
        }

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
        $request->validate([
            'area_id' => 'required|string',
            'store_name' => 'required|string',
            'store_address' => 'required'
        ]);

        $user = $request->user();
        if ($user->position_id != 'PST-002') {
            return response()->json([
                'message' => 'Unauthorized.'
            ], 401);
        }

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
        $storeLocation = StoreLocation::findOrFail($store_location_id);

        if ($user->position_id != 'PST-002') {
            return response()->json([
                'message' => 'Unauthorized'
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
}
