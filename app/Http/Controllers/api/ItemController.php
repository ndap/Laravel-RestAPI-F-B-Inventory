<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::with(['itemUoMTypeTrans.uom', 'itemUoMTypeTrans.transactionType']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('item_id', 'like', '%' . $search . '%')
                    ->orWhere('item_name', 'like', '%' . $search . '%')
                    ->orWhereHas('itemUoMTypeTrans.uom', function ($uomQuery) use ($search) {
                        $uomQuery->where('uom_name', 'like', '%' . $search . '%');
                    });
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
        $items = $query->paginate($perPage);

        return response()->json([
            'data' => ItemResource::collection($items),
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
        $item = Item::with(['itemUoMTypeTrans.uom', 'itemUoMTypeTrans.transactionType'])->findOrFail($id);
        return new ItemResource($item);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_item')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'item_name' => 'required|string|unique:items,item_name',
        ]);

        $item = Item::create([
            'item_name' => $request->item_name,
            'isActive' => true,
        ]);

        return response()->json([
            'message' => 'Item created',
            'data' => new ItemResource($item->load(['itemUoMTypeTrans.uom', 'itemUoMTypeTrans.transactionType']))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_item')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $item = Item::findOrFail($id);

        $validated = $request->validate([
            'item_name' => 'required|string|unique:items,item_name,' . $item->item_id . ',item_id',
        ]);

        $item->item_name = $request->item_name;
        $item->save();

        return response()->json([
            'message' => 'Item updated',
            'data' => new ItemResource($item->load(['itemUoMTypeTrans.uom', 'itemUoMTypeTrans.transactionType']))
        ]);
    }
}
