<?php

namespace App\Http\Controllers\api;

use Exception;
use App\Models\Item;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\StockOpnameResource;

class StockOpnameController extends Controller
{
    public function index()
    {
        $stockOpname = StockOpname::with('stockOpnameDetail')->get();
        return response()->json([
            'data' => StockOpnameResource::collection($stockOpname)
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'stock_opname_date' => 'required',
            'input_date' => 'required',
            'store_location_by_id' => 'required|exists:store_location,store_location_id',
            'counted_by_id' => 'required|exists:users,employee_id',
            'prepared_by_id' => 'required|exists:users,employee_id',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        if (!$user->canAction('create_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Check UoM and Transaction Type configuration
        foreach ($validated['details'] as $detail) {
            $item = Item::with('itemUoMTypeTrans')->find($detail['item_id']);
            if (!$item || !$item->itemUoMTypeTrans()->exists()) {
                return response()->json([
                    'message' => 'The selected item does not have UoM and Transaction Type configuration.',
                    'item_id' => $detail['item_id']
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $stockOpname = StockOpname::create([
                'stock_opname_date' => $validated['stock_opname_date'],
                'input_date' => $validated['input_date'],
                'store_location_by_id' => $validated['store_location_by_id'],
                'counted_by_id' => $validated['counted_by_id'],
                'prepared_by_id' => $validated['prepared_by_id'],
                'status' => 'on going',
                'created_by_id' => $user->employee_id,
                'created_at' => now(),
            ]);

            foreach ($validated['details'] as $detail) {
                $stockOpname->stockOpnameDetail()->create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity']
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Successfully created stock opname',
                'data' => new StockOpnameResource($stockOpname)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function show($stock_opname_id)
    {
        $stockOpname = StockOpname::with('stockOpnameDetail')->findOrFail($stock_opname_id);
        return response()->json([
            'data' => new StockOpnameResource($stockOpname)
        ]);
    }

    public function update(Request $request, $stock_opname_id)
    {
        $validated = $request->validate([
            'stock_opname_date' => 'sometimes',
            'input_date' => 'sometimes',
            'store_location_by_id' => 'sometimes|exists:store_location,store_location_id',
            'counted_by_id' => 'sometimes|exists:users,employee_id',
            'prepared_by_id' => 'sometimes|exists:users,employee_id',
            'details' => 'sometimes|array|min:1',
            'details.*.item_id' => 'sometimes|exists:items,item_id',
            'details.*.quantity' => 'sometimes|integer|min:1',
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Check UoM and Transaction Type configuration
        foreach ($validated['details'] as $detail) {
            $item = Item::with('itemUoMTypeTrans')->find($detail['item_id']);
            if (!$item || !$item->itemUoMTypeTrans()->exists()) {
                return response()->json([
                    'message' => 'The selected item does not have UoM and Transaction Type configuration.',
                    'item_id' => $detail['item_id']
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $stockOpname = StockOpname::findOrFail($stock_opname_id);
            if ($stockOpname->status !== 'on going') {
                throw new Exception('Cannot update processed material request');
            }

            $stockOpname->update([
                'stock_opname_date' => $validated['stock_opname_date'],
                'input_date' => $validated['input_date'],
                'store_location_by_id' => $validated['store_location_by_id'],
                'counted_by_id' => $validated['counted_by_id'],
                'prepared_by_id' => $validated['prepared_by_id'],
                'status' => 'on going',
                'updated_at' => now()
            ]);

            $stockOpname->stockOpnameDetail()->delete();
            foreach ($validated['details'] as $detail) {
                $stockOpname->stockOpnameDetail()->create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity']
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Successfully updated stock opname.',
                'data' => new StockOpnameResource($stockOpname)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(Request $request, $stock_opname_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_stock_opname')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $stockOpname = StockOpname::with('stockOpnameDetail')->findOrFail($stock_opname_id);
        if ($stockOpname->status !== 'on going') {
            throw new Exception('Cannot delete processed material request');
        }

        $stockOpname->stockOpnameDetail()->delete();
        $stockOpname->delete();
        return response()->json([
            'message' => 'Successfully deleted stock opname'
        ]);
    }
}
