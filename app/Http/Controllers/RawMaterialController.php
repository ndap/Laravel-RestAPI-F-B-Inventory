<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RawMaterialResource;
use App\Models\RawMaterial;
use Illuminate\Http\Request;

class RawMaterialController extends Controller
{
    // List & search
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('view_raw_material')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = RawMaterial::with('item');

        // Search by name or id
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('raw_material_id', 'like', "%$search%")
                  ->orWhere('raw_material_name', 'like', "%$search%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'raw_material_id');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $rawMaterials = $query->paginate($perPage);

        return response()->json([
            'data' => RawMaterialResource::collection($rawMaterials),
            'pagination' => [
                'current_page' => $rawMaterials->currentPage(),
                'last_page' => $rawMaterials->lastPage(),
                'per_page' => $rawMaterials->perPage(),
                'total' => $rawMaterials->total(),
            ]
        ]);
    }

    // Show detail
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('view_raw_material')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $rawMaterial = RawMaterial::with('item')->findOrFail($id);
        return new RawMaterialResource($rawMaterial);
    }

    // Create
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_raw_material')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'raw_material_name' => 'required|string|max:255',
            'item_id' => 'required|exists:items,item_id',
        ]);

        $rawMaterial = RawMaterial::create($validated);

        return response()->json([
            'message' => 'Raw material created',
            'data' => new RawMaterialResource($rawMaterial)
        ]);
    }

    // Update
    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_raw_material')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $rawMaterial = RawMaterial::findOrFail($id);

        $validated = $request->validate([
            'raw_material_name' => 'sometimes|string|max:255',
            'item_id' => 'sometimes|exists:items,item_id',
        ]);

        $rawMaterial->update($validated);

        return response()->json([
            'message' => 'Raw material updated',
            'data' => new RawMaterialResource($rawMaterial)
        ]);
    }
}
