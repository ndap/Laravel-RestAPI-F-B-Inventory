<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreLocationResource;
use App\Models\StoreLocation;
use Illuminate\Http\Request;

class StoreLocationController extends Controller
{
    public function index()
    {
        $storeLocations = StoreLocation::with('area')->get();
        return StoreLocationResource::collection($storeLocations);
    }

    public function show($id)
    {
        $storeLocation = StoreLocation::with('area')->findOrFail($id);
        return new StoreLocationResource($storeLocation);
    }
}
