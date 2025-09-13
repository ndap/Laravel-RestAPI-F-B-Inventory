<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaterialProductResource;
use App\Models\MaterialProduct;
use App\Models\RawMaterialItem;
use App\Models\RawMcTrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialProductController extends Controller
{
    public function index()
    {
        $materialProduct = MaterialProduct::with(['RawMcTrans'])->get();
        return response()->json([
            'data' => MaterialProductResource::collection($materialProduct)
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'material_name' => 'required|string',
            'quantity' => 'required|integer|min:1',
            'uom_id' => 'required|exists:uom_s,uom_id',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
            'details.*.uom_id' => 'required|exists:uom_s,uom_id',
        ]);

        $user = $request->user();
        if (!$user->canAction('create_material_product')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            $materialProduct = MaterialProduct::create([
                'material_name' => $request->material_name,
                'quantity' => $request->quantity,
                'uom_id' => $request->uom_id,
                'created_by_id' => $user->employee_id,
                'created_at' => now(),
                'updated_at' => null
            ]);

            foreach ($request->details as $detail) {
                $rawMaterialItem = RawMaterialItem::create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity'],
                    'uom_id' => $detail['uom_id']
                ]);

                RawMcTrans::create([
                    'material_product_id' => $materialProduct->material_product_id,
                    'raw_material_item_id' => $rawMaterialItem->raw_material_item_id
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Successfully create Product',
                'data' => new MaterialProductResource($materialProduct)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($material_product_id)
    {
        $materialProduct = MaterialProduct::with(['RawMcTrans'])->findOrFail($material_product_id);
        return response()->json([
            'data' => new MaterialProductResource($materialProduct)
        ]);
    }

    public function update(Request $request, $material_product_id)
    {
        $request->validate([
            'material_name' => 'required|string',
            'quantity' => 'required|integer|min:1',
            'uom_id' => 'required|exists:uom_s,uom_id',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
            'details.*.uom_id' => 'required|exists:uom_s,uom_id',
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_material_product')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $materialProduct = MaterialProduct::findOrFail($material_product_id);

        DB::beginTransaction();
        try {
            // Update main material product data
            $materialProduct->update([
                'material_name' => $request->material_name,
                'quantity' => $request->quantity,
                'uom_id' => $request->uom_id,
                'updated_by_id' => $user->employee_id,
                'updated_at' => now()
            ]);

            // Delete existing raw material items and transactions
            $existingTrans = RawMcTrans::where('material_product_id', $materialProduct->material_product_id)->get();
            foreach ($existingTrans as $trans) {
                $rawMaterialItem = $trans->RawMaterialItem;
                $trans->delete();
                if ($rawMaterialItem) {
                    $rawMaterialItem->delete();
                }
            }

            // Create new raw material items and transactions
            foreach ($request->details as $detail) {
                $rawMaterialItem = RawMaterialItem::create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity'],
                    'uom_id' => $detail['uom_id']
                ]);

                RawMcTrans::create([
                    'material_product_id' => $materialProduct->material_product_id,
                    'raw_material_item_id' => $rawMaterialItem->raw_material_item_id
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Successfully updated Material Product',
                'data' => new MaterialProductResource($materialProduct->fresh(['RawMcTrans']))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(Request $request, $material_product_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_material_product')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $materialProduct = MaterialProduct::findOrFail($material_product_id);

        DB::beginTransaction();
        try {
            $existingTrans = RawMcTrans::where('material_product_id', $materialProduct->material_product_id)->get();
            foreach ($existingTrans as $trans) {
                $rawMaterialItem = $trans->RawMaterialItem;
                $trans->delete();
                if ($rawMaterialItem) {
                    $rawMaterialItem->delete();
                }
            }
            $materialProduct->delete();

            DB::commit();
            return response()->json([
                'message' => 'Successfully deleted Material Product'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete', 'error' => $e->getMessage()], 500);
        }
    }
}
