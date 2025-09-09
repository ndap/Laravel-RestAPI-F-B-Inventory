<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WasteReasonResource;
use App\Models\WasteReason;
use Illuminate\Http\Request;

class WasteReasonController extends Controller
{
    public function index(Request $request)
    {
        $query = WasteReason::with(['createdBy', 'updatedBy']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('waste_reason_id', 'like', '%' . $search . '%')
                    ->orWhere('waste_name', 'like', '%' . $search . '%')
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by isActive
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Filter by created_by_id
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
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
        $reasons = $query->paginate($perPage);

        return response()->json([
            'data' => WasteReasonResource::collection($reasons),
            'pagination' => [
                'current_page' => $reasons->currentPage(),
                'last_page' => $reasons->lastPage(),
                'per_page' => $reasons->perPage(),
                'total' => $reasons->total(),
            ]
        ]);
    }

    public function show($id)
    {
        $reason = WasteReason::with(['createdBy', 'updatedBy'])->findOrFail($id);
        return new WasteReasonResource($reason);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'waste_name' => 'required|string',
            'isActive' => 'boolean'
        ]);

        $reason = WasteReason::create([
            'waste_name' => $request->waste_name,
            'created_by_id' => $user->employee_id,
            'created_at' => now(),
            'isActive' => $request->input('isActive', true),
        ]);

        
        return response()->json([
            'message' => 'Waste reason created',
            'data' => new WasteReasonResource($reason->fresh(['createdBy']))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();

        $validated = $request->validate([
            'waste_name' => 'sometimes|string',
            'isActive' => 'sometimes|boolean'
        ]);

        $reason = WasteReason::findOrFail($id);

        if ($request->has('waste_name')) $reason->waste_name = $request->waste_name;
        if ($request->has('isActive')) $reason->isActive = $request->isActive;
        $reason->updated_by_id = $user->employee_id;
        $reason->updated_at = now();
        $reason->save();

        return response()->json([
            'message' => 'Waste reason updated',
            'data' => new WasteReasonResource($reason->fresh(['createdBy', 'updatedBy']))
        ]);
    }
}
