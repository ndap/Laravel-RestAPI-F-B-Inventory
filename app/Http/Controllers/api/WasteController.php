<?php

namespace App\Http\Controllers\api;

use App\Models\Waste;
use App\Models\WasteDetail;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\WasteResource;
use Dotenv\Store\File\Reader;

class WasteController extends Controller
{
    public function index()
    {
        $wastes = Waste::with([
            'createdBy',
            'approvedAMBy',
            'approvedACCBy',
            'rejectedBy',
            'wasteDetail.wasteReason'
        ])->get();

        return WasteResource::collection($wastes);
    }

    public function show($id)
    {
        $waste = Waste::with([
            'createdBy',
            'approvedAMBy',
            'approvedACCBy',
            'rejectedBy',
            'wasteDetail.wasteReason'
        ])->findOrFail($id);

        return new WasteResource($waste);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'waste_date' => 'required|date',
            'remarks' => 'required|string',
            'detail.item_id' => 'required|exists:items,item_id',
            'detail.quantity' => 'required|numeric|min:1',
            'detail.waste_reason_id' => 'required|exists:waste_reasons,waste_reason_id',
        ]);

        DB::beginTransaction();
        try {
            $waste = Waste::create([
                'waste_id' => (string) Str::uuid(),
                'waste_date' => $request->waste_date,
                'created_by_id' => $user->employee_id,
                'remarks' => $request->remarks,
            ]);

            WasteDetail::create([
                'waste_detail_id' => (string) Str::uuid(),
                'waste_id' => $waste->waste_id,
                'item_id' => $request->detail['item_id'],
                'quantity' => $request->detail['quantity'],
                'waste_reason_id' => $request->detail['waste_reason_id'],
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Waste created',
                'data' => new WasteResource($waste->fresh([
                    'createdBy',
                    'wasteDetail.wasteReason'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'waste_date' => 'sometimes|date',
            'remarks' => 'sometimes|string',
            'detail.item_id' => 'sometimes|exists:items,item_id',
            'detail.quantity' => 'sometimes|numeric|min:1',
            'detail.waste_reason_id' => 'sometimes|exists:waste_reasons,waste_reason_id',
        ]);

        $waste = Waste::findOrFail($id);

        DB::beginTransaction();
        try {
            if ($request->has('waste_date')) $waste->waste_date = $request->waste_date;
            if ($request->has('remarks')) $waste->remarks = $request->remarks;
            $waste->save();

            if ($request->has('detail')) {
                $detail = $waste->wasteDetail;
                if ($detail) {
                    if (isset($request->detail['item_id'])) $detail->item_id = $request->detail['item_id'];
                    if (isset($request->detail['quantity'])) $detail->quantity = $request->detail['quantity'];
                    if (isset($request->detail['waste_reason_id'])) $detail->waste_reason_id = $request->detail['waste_reason_id'];
                    $detail->save();
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Waste updated',
                'data' => new WasteResource($waste->fresh([
                    'createdBy',
                    'wasteDetail.wasteReason'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_waste')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        $waste = Waste::findOrFail($id);

        DB::beginTransaction();
        try {
            $waste->wasteDetail()->delete();
            $waste->delete();
            DB::commit();
            return response()->json(['message' => 'Waste deleted']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function approveAM(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_am_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $waste = Waste::findOrFail($id);

        if ($waste->approved_am_by_id || $waste->approved_am_at) {
            return response()->json(['message' => 'Already approved by AM'], 400);
        }

        $waste->update([
            'approved_am_by_id' => $user->employee_id,
            'approved_am_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        return response()->json([
            'message' => 'Approved by Area Manager',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }

    public function approveACC(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_acc_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $waste = Waste::findOrFail($id);

        if (!$waste->approved_am_by_id) {
            return response()->json(['message' => 'Must be approved by AM first'], 400);
        }
        if ($waste->approved_acc_by_id || $waste->approved_acc_at) {
            return response()->json(['message' => 'Already approved by ACC'], 400);
        }

        $waste->update([
            'approved_acc_by_id' => $user->employee_id,
            'approved_acc_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejected_reason' => null,
        ]);

        return response()->json([
            'message' => 'Approved by ACC',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }

    public function reject(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('rejected_waste')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $waste = Waste::findOrFail($id);

        // Tidak bisa reject jika sudah approved ACC
        if ($waste->approved_acc_by_id) {
            return response()->json(['message' => 'Cannot reject, already approved by ACC'], 400);
        }

        $validated = $request->validate([
            'rejected_reason' => 'required|string'
        ]);

        $waste->update([
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'approved_am_by_id' => null,
            'approved_am_at' => null,
            'approved_acc_by_id' => null,
            'approved_acc_at' => null,
        ]);

        return response()->json([
            'message' => 'Waste rejected',
            'data' => new WasteResource($waste->fresh([
                'createdBy',
                'approvedAMBy',
                'approvedACCBy',
                'rejectedBy',
                'wasteDetail.wasteReason'
            ]))
        ]);
    }
}
