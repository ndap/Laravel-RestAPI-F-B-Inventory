<?php

namespace App\Http\Controllers\Api;

use Exception;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\MaterialRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Notifications\RejectNotification;
use App\Notifications\ApproveNotification;
use App\Http\Controllers\api\TaskController;
use App\Http\Resources\MaterialRequestResource;

class MaterialRequestController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user()->load(['area', 'storeLocation']);

            // Get the area_id from user's direct area_id or from store_location->area_id
            $userAreaId = $user->area_id;
            $userStoreId = $user->store_location_id;

            // Check if user has area with area_name 'All' - if so, show all material requests
            $userAreaName = $user->area ? $user->area->area_name : null;

            // Start building the query
            $query = MaterialRequest::with([
                'materialRequestDetail.item.itemUoMTypeTrans.uom',
                'materialRequestDetail.item.itemUoMTypeTrans.transactionType',
                'createdBy.area',
                'createdBy.storeLocation',
                'approvedAreaManagerBy',
                'rejectedBy'
            ]);

            // Apply area filtering based on user permissions and area
            if ($userAreaName !== 'All') {
                if ($user->canAction('approved_am_material_request')) {
                    // Area Manager can see material requests from users in their area
                    $query->whereHas('createdBy', function ($subQuery) use ($userAreaId) {
                        $subQuery->where(function ($areaQuery) use ($userAreaId) {
                            // Check if created_by user has direct area_id that matches
                            $areaQuery->where('area_id', $userAreaId);
                        });
                    });
                } else {
                    // Regular user can only see material requests from their store location
                    $query->whereHas('createdBy', function ($subQuery) use ($userStoreId) {
                        $subQuery->where('store_location_id', $userStoreId);
                    });
                }
            }

            // Apply search filter if provided
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('material_request_id', 'like', '%' . $search . '%')
                        ->orWhere('reason', 'like', '%' . $search . '%')
                        ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                            $userQuery->where('full_name', 'like', '%' . $search . '%');
                        });
                });
            }

            // Apply date range filter if provided
            if ($request->has('start_date') && $request->start_date) {
                $query->where('requested_date', '>=', $request->start_date);
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->where('requested_date', '<=', $request->end_date);
            }

            // Apply status filter if provided
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Apply sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Apply pagination
            $perPage = $request->get('per_page', 15);
            $materialRequests = $query->paginate($perPage);

            return response()->json([
                'data' => MaterialRequestResource::collection($materialRequests),
                'pagination' => [
                    'current_page' => $materialRequests->currentPage(),
                    'last_page' => $materialRequests->lastPage(),
                    'per_page' => $materialRequests->perPage(),
                    'total' => $materialRequests->total(),
                ]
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
                'materialRequestDetail.item.itemUoMTypeTrans.uom',
                'materialRequestDetail.item.itemUoMTypeTrans.transactionType',
                'createdBy'
            ]);

            // Notify approvers by role and area (role: approved_am_material_request)
            $areaIdForNotification = $materialRequest->createdBy ? $materialRequest->createdBy->area_id : $user->area_id;

            $approvers = User::whereHas('position.actions', function ($q) {
                $q->where('roles.role_name', 'approved_am_material_request')
                    ->where('position_role_trans.is_allowed', true);
            })->where(function ($q) use ($areaIdForNotification) {
                // Approvers with Area "All" get all notifications
                $q->whereHas('area', function ($qa) {
                    $qa->where('area_name', 'All');
                })->orWhere('area_id', $areaIdForNotification);
            })->get();

            foreach ($approvers as $approver) {
                $approver->notify(new ApproveNotification(
                    $materialRequest,
                    'This material request need area manager approval',
                    'Material Request Need Approval',
                    '/api/material-requests/' . $materialRequest->material_request_id
                ));
            }
            TaskController::createApprovalTask($materialRequest, 'Area Manager', $materialRequest->due_date, $user);

            return response()->json([
                'message' => 'Successfully created material request',
                'data' => new MaterialRequestResource($materialRequest)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Error creating material request: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($material_request_id)
    {
        try {
            $materialRequest = MaterialRequest::with([
                'materialRequestDetail.item.itemUoMTypeTrans.uom',
                'materialRequestDetail.item.itemUoMTypeTrans.transactionType',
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

    /**
     * Helper untuk update status expired jika due_date lewat
     */
    protected function checkAndExpire(MaterialRequest $materialRequest)
    {
        if ($materialRequest->status !== 'expired' && now()->gt(\Carbon\Carbon::parse($materialRequest->due_date))) {
            $materialRequest->update(['status' => 'expired']);
        }
    }

    public function update(Request $request, $material_request_id)
    {
        try {
            $materialRequest = MaterialRequest::findOrFail($material_request_id);

            // Cek dan update status expired jika perlu
            $this->checkAndExpire($materialRequest);

            if ($materialRequest->status === 'expired') {
                return response()->json(['message' => 'Material request sudah expired dan tidak bisa diubah.'], 403);
            }

            $validated = $request->validate([
                'requested_date' => 'sometimes|date',
                'due_date' => 'sometimes|date|after:requested_date',
                'reason' => 'sometimes|string',
                'details' => 'sometimes|array|min:1',
                'details.*.item_id' => [
                    'sometimes',
                    'exists:items,item_id',
                ],
                'details.*.quantity' => 'sometimes|integer|min:1',
            ]);

            DB::beginTransaction();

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
                'materialRequestDetail.item.itemUoMTypeTrans.uom',
                'materialRequestDetail.item.itemUoMTypeTrans.transactionType',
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
        $materialRequest = MaterialRequest::findOrFail($material_request_id);

        // Cek dan update status expired jika perlu
        $this->checkAndExpire($materialRequest);

        if ($materialRequest->status === 'expired') {
            return response()->json(['message' => 'Material request sudah expired dan tidak bisa di-approve.'], 403);
        }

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

        // Hapus task approval untuk Area Manager
        TaskController::removeApprovalTask($materialRequest, 'Area Manager');

        // Notify the user who created the material request
        if ($materialRequest->createdBy) {
            $materialRequest->createdBy->notify(new ApproveNotification(
                $materialRequest,
                'Your material request has been approved by Area Manager',
                'Material Request Approved',
                '/api/material-requests/' . $materialRequest->material_request_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager']
            ));
        }

        return response()->json([
            'message' => "You've been approved this proposal.",
            'data' => new MaterialRequestResource($materialRequest)
        ]);
    }

    public function reject(Request $request, $material_request_id)
    {
        $materialRequest = MaterialRequest::findOrFail($material_request_id);

        // Cek dan update status expired jika perlu
        $this->checkAndExpire($materialRequest);

        if ($materialRequest->status === 'expired') {
            return response()->json(['message' => 'Material request sudah expired dan tidak bisa di-reject.'], 403);
        }

        $request->validate([
            'rejected_reason' => 'required|string'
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
        if (!$user->canAction('rejected_material_request')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialRequest->update([
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'status' => 'rejected'
        ]);

        // Hapus task approval untuk Area Manager
        TaskController::removeApprovalTask($materialRequest, 'Area Manager');

        if ($materialRequest->createdBy) {
            $materialRequest->createdBy->notify(new RejectNotification(
                $materialRequest,
                'Your material request has been rejected by Area Manager',
                'Material Request Rejected',
                '/api/material-requests/' . $materialRequest->material_request_id,
                ['rejected_by_name' => $user->full_name, 'rejected_level' => 'Area Manager']
            ));
        }

        return response()->json([
            'message' => "You've been rejected this proposal.",
            'data' => new MaterialRequestResource($materialRequest)
        ]);
    }

    public function decline(Request $request, $material_request_id)
    {
        $request->validate([
            'rejected_reason' => 'required|string'
        ]);


        $materialRequest = MaterialRequest::findOrFail($material_request_id);
        if ($materialRequest->rejected_by_id != null || $materialRequest->rejected_at != null) {
            return response()->json([
                'message' => 'This proposal has rejected.'
            ], 422);
        }

        $user = $request->user();
        if (!$user->canAction('rejected_material_request')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $materialRequest->update([
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'status' => 'declined'
        ]);

        if ($materialRequest->createdBy) {
            $materialRequest->createdBy->notify(new RejectNotification(
                $materialRequest,
                'Your material request has been declined by Area Manager',
                'Material Request Declined',
                '/api/material-requests/' . $materialRequest->material_request_id,
                ['declined_by_name' => $user->full_name, 'declined_level' => 'Area Manager']
            ));
        }

        return response()->json([
            'message' => "You've been declined this proposal.",
            'data' => new MaterialRequestResource($materialRequest)
        ]);
    }
}
