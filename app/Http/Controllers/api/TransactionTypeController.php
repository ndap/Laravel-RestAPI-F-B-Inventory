<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionTypeResource;
use App\Models\TransactionType;
use Illuminate\Http\Request;

class TransactionTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = TransactionType::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('transaction_type_id', 'like', '%' . $search . '%')
                    ->orWhere('transaction_type_name', 'like', '%' . $search . '%');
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
        $types = $query->paginate($perPage);

        return response()->json([
            'data' => TransactionTypeResource::collection($types),
            'pagination' => [
                'current_page' => $types->currentPage(),
                'last_page' => $types->lastPage(),
                'per_page' => $types->perPage(),
                'total' => $types->total(),
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $type = TransactionType::findOrFail($id);
        return new TransactionTypeResource($type);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_transaction_type')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'transaction_type_name' => 'required|string|unique:transaction_types,transaction_type_name',
        ]);

        $type = TransactionType::create([
            'transaction_type_name' => $request->transaction_type_name,
        ]);

        return response()->json([
            'message' => 'Transaction type created',
            'data' => new TransactionTypeResource($type)
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_transaction_type')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $type = TransactionType::findOrFail($id);

        $validated = $request->validate([
            'transaction_type_name' => 'required|string|unique:transaction_types,transaction_type_name,' . $type->transaction_type_id . ',transaction_type_id',
        ]);

        $type->transaction_type_name = $request->transaction_type_name;
        $type->save();

        return response()->json([
            'message' => 'Transaction type updated',
            'data' => new TransactionTypeResource($type)
        ]);
    }
}
