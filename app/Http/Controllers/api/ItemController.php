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
        $items = Item::with(['uomTypeTrans', 'uom'])->get();
        return ItemResource::collection($items);
    }

    public function show(Request $request, $id)
    {
        $item = Item::with(['uomTypeTrans', 'uom'])->findOrFail($id);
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
            'uom_id' => 'required|exists:uom_s,uom_id',
        ]);

        $item = Item::create([
            'item_name' => $request->item_name,
            'uom_id' => $request->uom_id,
        ]);

        return response()->json([
            'message' => 'Item created',
            'data' => new ItemResource($item->load(['uomTypeTrans', 'uom']))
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
            'uom_id' => 'required|exists:uom_s,uom_id',
        ]);

        $item->item_name = $request->item_name;
        $item->uom_id = $request->uom_id;
        $item->save();

        return response()->json([
            'message' => 'Item updated',
            'data' => new ItemResource($item->load(['uomTypeTrans', 'uom']))
        ]);
    }
}
