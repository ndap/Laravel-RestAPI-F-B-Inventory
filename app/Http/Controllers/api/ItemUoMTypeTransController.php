<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ItemUoMTypeTransResource;
use App\Models\ItemUoMTypeTrans;
use Illuminate\Http\Request;

class ItemUoMTypeTransController extends Controller
{
    public function index(Request $request)
    {
        $query = ItemUoMTypeTrans::with(['uom', 'item', 'transactionType']);

        // Filter by item_id
        if ($request->has('item_id') && $request->item_id) {
            $query->where('item_id', $request->item_id);
        }

        // Filter by uom_id
        if ($request->has('uom_id') && $request->uom_id) {
            $query->where('uom_id', $request->uom_id);
        }

        // Filter by transaction_type_id
        if ($request->has('transaction_type_id') && $request->transaction_type_id) {
            $query->where('transaction_type_id', $request->transaction_type_id);
        }

        // Filter by isActive
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $items = $query->paginate($perPage);

        return response()->json([
            'data' => ItemUoMTypeTransResource::collection($items),
            'pagination' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $item = ItemUoMTypeTrans::with(['uom', 'item', 'transactionType'])->findOrFail($id);
        return new ItemUoMTypeTransResource($item);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_item') && !$user->canAction('edit_item')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'item_id' => 'required|exists:items,item_id',
            'uom_id' => 'required|exists:uom_s,uom_id',
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        // Check if combination already exists
        $existing = ItemUoMTypeTrans::where('item_id', $request->item_id)
            ->where('uom_id', $request->uom_id)
            ->where('transaction_type_id', $request->transaction_type_id)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'This UoM and Transaction Type combination already exists for this item'
            ], 422);
        }

        $item = ItemUoMTypeTrans::create([
            'item_id' => $request->item_id,
            'uom_id' => $request->uom_id,
            'transaction_type_id' => $request->transaction_type_id,
            'isActive' => true,
        ]);

        return response()->json([
            'message' => 'Item UoM Type Trans created',
            'data' => new ItemUoMTypeTransResource($item->load(['uom', 'item', 'transactionType']))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('create_item') && !$user->canAction('edit_item')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $item = ItemUoMTypeTrans::findOrFail($id);

        $validated = $request->validate([
            'item_id' => 'required|exists:items,item_id',
            'uom_id' => 'required|exists:uom_s,uom_id',
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        // Check if combination already exists (excluding current record)
        $existing = ItemUoMTypeTrans::where('item_id', $request->item_id)
            ->where('uom_id', $request->uom_id)
            ->where('transaction_type_id', $request->transaction_type_id)
            ->where('iut_trans_id', '!=', $id)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'This UoM and Transaction Type combination already exists for this item'
            ], 422);
        }

        $item->item_id = $request->item_id;
        $item->uom_id = $request->uom_id;
        $item->transaction_type_id = $request->transaction_type_id;
        $item->save();

        return response()->json([
            'message' => 'Item UoM Type Trans updated',
            'data' => new ItemUoMTypeTransResource($item->load(['uom', 'item', 'transactionType']))
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('create_item') && !$user->canAction('edit_item') && !$user->canAction('delete_item')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $item = ItemUoMTypeTrans::findOrFail($id);
        $item->delete();

        return response()->json([
            'message' => 'Item UoM Type Trans deleted'
        ]);
    }
}
