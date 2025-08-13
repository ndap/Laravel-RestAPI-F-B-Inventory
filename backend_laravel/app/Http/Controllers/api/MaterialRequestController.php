<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaterialRequestResource;
use App\Models\Item;
use App\Models\MaterialRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class MaterialRequestController extends Controller
{
    public function index()
    {
        try {
            $materialRequests = MaterialRequest::with([
                'materialRequestDetail.items.itemUoMTypeTrans.uom',
                'materialRequestDetail.items.itemUoMTypeTrans.transactionType',
                'createdBy',
                'approvedAreaManagerBy',
                'rejectedBy'
            ])->get();

            return response()->json([
                'data' => MaterialRequestResource::collection($materialRequests)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Error fetching material requests: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'requested_date' => 'required|date',
                'due_date' => 'required|date|after:requested_date',
                'reason' => 'required|string',
                'details' => 'required|array|min:1',
                'details.*.item_id' => [
                    'required',
                    'exists:items,item_id',
                ],
                'details.*.quantity' => 'required|integer|min:1',
            ]);

            $user = $request->user();
            if (!$user->canAction('create_material_request')) {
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

            $materialRequest = MaterialRequest::create([
                'requested_date' => $validated['requested_date'],
                'due_date' => $validated['due_date'],
                'reason' => $validated['reason'],
                'status' => 'pending',
                'created_by_id' => $user->employee_id,
                'isSubmission' => false
            ]);

            foreach ($validated['details'] as $detail) {
                $materialRequest->materialRequestDetail()->create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity']
                ]);
            }

            DB::commit();

            $materialRequest->load([
                'materialRequestDetail.items.itemUoMTypeTrans.uom',
                'materialRequestDetail.items.itemUoMTypeTrans.transactionType',
                'createdBy'
            ]);

            return response()->json([
                'message' => 'Material request created successfully',
                'data' => new MaterialRequestResource($materialRequest)
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function show($material_request_id)
    {
        try {
            $materialRequest = MaterialRequest::with([
                'materialRequestDetail.items.itemUoMTypeTrans.uom',
                'materialRequestDetail.items.itemUoMTypeTrans.transactionType',
                'createdBy',
                'approvedAreaManagerBy',
                'rejectedBy'
            ])->findOrFail($material_request_id);

            return response()->json([
                'data' => new MaterialRequestResource($materialRequest)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Material request not found'
            ], 404);
        }
    }

    public function update(Request $request, $material_request_id)
    {
        try {
            $validated = $request->validate([
                'requested_date' => 'required|date',
                'due_date' => 'required|date|after:requested_date',
                'reason' => 'required|string',
                'details' => 'required|array|min:1',
                'details.*.item_id' => [
                    'required',
                    'exists:items,item_id',
                ],
                'details.*.quantity' => 'required|integer|min:1',
            ]);

            DB::beginTransaction();

            $materialRequest = MaterialRequest::findOrFail($material_request_id);

            $user = $request->user();
            if (!$user->canAction('edit_material_request')) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            if ($materialRequest->status !== 'pending') {
                throw new Exception('Cannot update processed material request');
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

            $materialRequest->update([
                'requested_date' => $validated['requested_date'],
                'due_date' => $validated['due_date'],
                'reason' => $validated['reason'],
                'updated_at' => now()
            ]);

            $materialRequest->materialRequestDetail()->delete();

            foreach ($validated['details'] as $detail) {
                $materialRequest->materialRequestDetail()->create([
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity']
                ]);
            }

            DB::commit();

            $materialRequest->load([
                'materialRequestDetail.items.itemUoMTypeTrans.uom',
                'materialRequestDetail.items.itemUoMTypeTrans.transactionType',
                'createdBy'
            ]);

            return response()->json([
                'message' => 'Material request updated successfully',
                'data' => new MaterialRequestResource($materialRequest)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(Request $request, $material_request_id)
    {
        try {
            DB::beginTransaction();

            $materialRequest = MaterialRequest::findOrFail($material_request_id);

            $user = $request->user();
            if (!$user->canAction('delete_material_request')) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            if ($materialRequest->status !== 'pending') {
                throw new Exception('Cannot delete processed material request');
            }

            $materialRequest->materialRequestDetail()->delete();
            $materialRequest->materialRequestSumTrans()->delete();
            $materialRequest->delete();

            DB::commit();

            return response()->json([
                'message' => 'Material request deleted successfully'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function approveAreaManager(Request $request, $material_request_id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_am_material_request')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialRequest = MaterialRequest::findOrFail($material_request_id);
        if ($materialRequest->approved_am_by_id != null || $materialRequest->approved_am_at != null) {
            return response()->json([
                'message' => 'This proposal has approved.'
            ], 422);
        }
        if ($materialRequest->rejected_by_id != null || $materialRequest->rejected_at != null) {
            return response()->json([
                'message' => 'This proposal has rejected.'
            ], 422);
        }

        $materialRequest->update([
            'approved_am_by_id' => $user->employee_id,
            'approved_am_at' => now(),
            'status' => 'approved area manager'
        ]);

        return response()->json([
            'message' => "You've been approved this proposal.",
            'data' => new MaterialRequestResource($materialRequest)
        ]);
    }

    public function reject(Request $request, $material_request_id)
    {
        $request->validate([
            'rejected_reason' => 'required'
        ]);


        $materialRequest = MaterialRequest::findOrFail($material_request_id);
        if ($materialRequest->approved_am_by_id != null || $materialRequest->approved_am_at != null) {
            return response()->json([
                'message' => 'This proposal has approved.'
            ], 422);
        }
        if ($materialRequest->rejected_by_id != null || $materialRequest->rejected_at != null) {
            return response()->json([
                'message' => 'This proposal has rejected.'
            ], 422);
        }

        $user = $request->user();
        if (!$user->canAction('rejected_am_material_request')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialRequest->update([
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'status' => 'rejected'
        ]);

        return response()->json([
            'message' => "You've been rejected this proposal.",
            'data' => new MaterialRequestResource($materialRequest)
        ]);
    }
}
