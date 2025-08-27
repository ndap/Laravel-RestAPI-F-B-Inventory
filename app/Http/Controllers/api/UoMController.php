<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UoMResource;
use App\Models\UoM;
use Illuminate\Http\Request;

class UoMController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = UoM::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('uom_id', 'like', '%' . $search . '%')
                    ->orWhere('uom_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by isActive
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Filter by created date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $uoms = $query->paginate($perPage);

        return response()->json([
            'data' => UoMResource::collection($uoms),
            'pagination' => [
                'current_page' => $uoms->currentPage(),
                'last_page' => $uoms->lastPage(),
                'per_page' => $uoms->perPage(),
                'total' => $uoms->total(),
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $uom = UoM::findOrFail($id);
        return new UoMResource($uom);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_uom')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'uom_name' => 'required|string|unique:uom_s,uom_name',
        ]);

        $uom = UoM::create([
            'uom_name' => $request->uom_name,
        ]);

        return response()->json([
            'message' => 'UoM created',
            'data' => new UoMResource($uom)
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_uom')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $uom = UoM::findOrFail($id);

        $validated = $request->validate([
            'uom_name' => 'required|string|unique:uom_s,uom_name,' . $uom->uom_id . ',uom_id',
        ]);

        $uom->uom_name = $request->uom_name;
        $uom->save();

        return response()->json([
            'message' => 'UoM updated',
            'data' => new UoMResource($uom)
        ]);
    }
}
