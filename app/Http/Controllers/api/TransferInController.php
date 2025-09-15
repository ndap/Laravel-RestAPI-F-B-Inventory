<?php

namespace App\Http\Controllers\api;

use Exception;
use App\Models\User;
use App\Models\Attachment;
use App\Models\TransferIn;
use App\Models\TransferOut;
use Illuminate\Http\Request;
use App\Models\StoreLocation;
use App\Models\TIAttachTrans;
use App\Models\TOAttachTrans;
use App\Models\TransferInDetail;
use App\Models\TransferOutDetail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\TransferInResource;
use App\Notifications\ApproveNotification;
use App\Http\Resources\TransferOutResource;
use App\Notifications\RejectNotification;
use App\Http\Controllers\api\TaskController;

class TransferInController extends Controller
{
    public function index(Request $request)
    {
        $query = TransferIn::with([
            'transferInDetail.item',
            'transferInAttachTrans.attachment',
            'transferOut',
            'storeSourceLocation',
            'storeDestLocation',
            'createdBy',
            'approvedSCMBy',
            'rejectedBy'
        ]);

        $user = $request->user()->load(['area', 'storeLocation']);
        $userAreaId = $user->area_id;
        $userStoreId = $user->store_location_id;
        $userAreaName = $user->area ? $user->area->area_name : null;

        // Apply area filtering based on user permissions and area
        if ($userAreaName !== 'All') {
            if ($user->canAction('approved_scm_transfer_in')) {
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

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('transfer_in_id', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('transferInDetail.item', function ($itemQuery) use ($search) {
                        $itemQuery->where('item_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('transferOut', function ($toQuery) use ($search) {
                        $toQuery->where('transfer_out_id', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by status (approved, rejected, pending)
        if ($request->has('status') && $request->status) {
            if ($request->status === 'approved') {
                $query->whereNotNull('approved_scm_by_id');
            } elseif ($request->status === 'rejected') {
                $query->whereNotNull('rejected_by_id');
            } elseif ($request->status === 'pending') {
                $query->whereNull('approved_scm_by_id')
                    ->whereNull('rejected_by_id');
            }
        }

        // Filter by receipt_date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('receipt_date', '>=', $request->start_date);
        }
        if ($request->has('end_date') && $request->end_date) {
            $query->where('receipt_date', '<=', $request->end_date);
        }

        // Filter by created_by
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $transferIns = $query->paginate($perPage);

        return response()->json([
            'data' => TransferInResource::collection($transferIns),
            'pagination' => [
                'current_page' => $transferIns->currentPage(),
                'last_page' => $transferIns->lastPage(),
                'per_page' => $transferIns->perPage(),
                'total' => $transferIns->total(),
            ]
        ]);
    }

    public function availableTransferOut(Request $request)
    {
        $user = $request->user();

        $query = TransferOut::with(['transferOutDetail', 'transferOutAttachTrans', 'sourceLocation', 'destinationLocation', 'createdBy'])
            ->where('isTransfer_in', false)->where('approved_am_by_id', '!=', null);

        if (!empty($user->store_location_id)) {
            $query->where('store_dest_loc_id', $user->store_location_id);
        } else {
            // If user has no store location, filter by user's area
            if (!empty($user->area_id)) {
                $areaName = optional($user->area)->area_name;
                if ($areaName && strtolower($areaName) === 'all') {
                    // show all transfer outs (no extra filter)
                } else {
                    $storeIdsInArea = StoreLocation::where('area_id', $user->area_id)
                        ->pluck('store_location_id');
                    $query->whereIn('store_dest_loc_id', $storeIdsInArea);
                }
            } else {
                // No store location and no area: return empty result
                $query->whereRaw('1 = 0');
            }
        }

        $transferOuts = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => TransferOutResource::collection($transferOuts)
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transfer_out_id' => 'required|string',
            'receipt_date' => 'required|date',
            'transfer_date' => 'required|date',
            'store_source_loc_id' => 'required|exists:store_location,store_location_id',
            'store_dest_loc_id' => 'required|exists:store_location,store_location_id',
            'note' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            // 'details.*.transfer_qty' => 'required|integer|min:1',
            'details.*.received_qty' => 'required|integer|min:1',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $user = $request->user();
        if (!$user->canAction('create_transfer_in')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        DB::beginTransaction();
        try {
            $transferIn = TransferIn::create([
                'transfer_out_id' => $request->transfer_out_id,
                'receipt_date' => $request->receipt_date,
                'transfer_date' => $request->transfer_date,
                'store_source_loc_id' => $request->store_source_loc_id,
                'store_dest_loc_id' => $request->store_dest_loc_id,
                'receiver_user_id' => $user->employee_id,
                'notes' => $request->notes,
                'created_by_id' => $user->employee_id,
                'created_at' => now()
            ]);

            // Create TransferInDetails
            foreach ($request->details as $detail) {
                $transferOutDetail = TransferOutDetail::where('transfer_out_id', $request->transfer_out_id)
                    ->where('item_id', $detail['item_id'])
                    ->first();

                if (!$transferOutDetail) {
                    throw new Exception("Transfer out detail not found for item_id: " . $detail['item_id']);
                }

                TransferInDetail::create([
                    'transfer_in_id' => $transferIn->transfer_in_id,
                    'item_id' => $detail['item_id'],
                    'transfer_qty' => $transferOutDetail->transfer_qty,
                    'received_qty' => $detail['received_qty']
                ]);
            }

            // Handle multiple attachment uploads if provided
            if ($request->hasFile('attachment_files')) {
                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $fileName = 'transfer_in_' . $transferIn->transfer_in_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $filePath = $file->storeAs('attachments/transfer_in', $fileName, 'public');

                    $attachment = Attachment::create([
                        'attachment_name' => $fileName,
                        'attachment_path' => $filePath,
                        'attachment_url' => Storage::url($filePath)
                    ]);

                    TIAttachTrans::create([
                        'transfer_in_id' => $transferIn->transfer_in_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            $transferOut = TransferOut::where('transfer_out_id', $request->transfer_out_id)->first();
            $transferOut->update([
                'isTransfer_in' => true
            ]);

            DB::commit();

            // Notify approvers by role and area (role: approved_scm_transfer_in)
            $areaIdForNotification = $transferIn->createdBy ? $transferIn->createdBy->area_id : $user->area_id;

            $approvers = User::whereHas('position.actions', function ($q) {
                $q->where('roles.role_name', 'approved_scm_transfer_in')
                    ->where('position_role_trans.is_allowed', true);
            })->where(function ($q) use ($areaIdForNotification) {
                // Approvers with Area "All" get all notifications
                $q->whereHas('area', function ($qa) {
                    $qa->where('area_name', 'All');
                })->orWhere('area_id', $areaIdForNotification);
            })->get();

            foreach ($approvers as $approver) {
                $approver->notify(new ApproveNotification(
                    $transferIn,
                    'This transfer in need supply chain management approval',
                    'Transfer In Need Approval',
                    '/api/transfer-ins/' . $transferIn->transfer_in_id
                ));
            }

    $transferIn->load('createdBy');
    TaskController::createApprovalTask($transferIn, 'Supply Chain Management', $transferIn->due_date ?? null, $transferIn->createdBy);
            return response()->json([
                'message' => 'Transfer in successfully created',
                'data' => new TransferInResource($transferIn)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create Transfer In',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($transfer_in_id)
    {
        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->findOrFail($transfer_in_id);
        return response()->json([
            'data' => new TransferInResource($transferIn)
        ]);
    }

    public function update(Request $request, $transfer_in_id)
    {
        $validated = $request->validate([
            'transfer_out_id' => 'sometimes|required|string',
            'receipt_date' => 'sometimes|required|date',
            'transfer_date' => 'sometimes|required|date',
            'store_source_loc_id' => 'sometimes|required|exists:store_location,store_location_id',
            'store_dest_loc_id' => 'sometimes|required|exists:store_location,store_location_id',
            'note' => 'nullable|string',
            'details' => 'sometimes|required|array|min:1',
            'details.*.item_id' => 'sometimes|required|exists:items,item_id',
            'details.*.transfer_qty' => 'sometimes|required|integer|min:1',
            'details.*.received_qty' => 'sometimes|required|integer|min:1',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $user = $request->user();
        if (!$user->canAction('edit_transfer_in')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->findOrFail($transfer_in_id);
        if ($transferIn->approved_scm_by_id || $transferIn->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out is already approved or rejected'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $transferIn->update([
                'transfer_out_id' => $request->transfer_out_id,
                'receipt_date' => $request->receipt_date,
                'transfer_date' => $request->transfer_date,
                'store_source_loc_id' => $request->store_source_loc_id,
                'store_dest_loc_id' => $request->store_dest_loc_id,
                'receiver_user_id' => $user->employee_id,
                'notes' => $request->notes,
                'updated_at' => now()
            ]);

            // Update details if provided
            if ($request->has('details')) {
                // Delete existing details
                TransferInDetail::where('transfer_in_id', $transferIn->transfer_in_id)->delete();

                // Create new details
                foreach ($request->details as $detail) {
                    $transferOutDetail = TransferOutDetail::where('transfer_out_id', $request->transfer_out_id)
                        ->where('item_id', $detail['item_id'])
                        ->first();

                    if (!$transferOutDetail) {
                        throw new Exception("Transfer out detail not found for item_id: " . $detail['item_id']);
                    }
                    TransferInDetail::create([
                        'transfer_in_id' => $transferIn->transfer_in_id,
                        'item_id' => $detail['item_id'],
                        'transfer_qty' => $transferOutDetail->transfer_qty,
                        'received_qty' => $detail['received_qty']
                    ]);
                }
            }

            // Handle multiple attachment uploads (replace all)
            if ($request->hasFile('attachment_files')) {
                $existingAttachments = TIAttachTrans::where('transfer_in_id', $transferIn->transfer_in_id)->get();
                foreach ($existingAttachments as $existing) {
                    $attachment = Attachment::find($existing->attachment_id);
                    $existing->delete();

                    if ($attachment) {
                        if ($attachment->attachment_path && Storage::disk('public')->exists($attachment->attachment_path)) {
                            Storage::disk('public')->delete($attachment->attachment_path);
                        }
                        $attachment->delete();
                    }
                }

                // Upload new attachments
                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $fileName = 'transfer_in_' . $transferIn->transfer_in_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $filePath = $file->storeAs('attachments/transfer_in', $fileName, 'public');

                    $attachment = Attachment::create([
                        'attachment_name' => $fileName,
                        'attachment_path' => $filePath,
                        'attachment_url' => Storage::url($filePath)
                    ]);

                    TIAttachTrans::create([
                        'transfer_in_id' => $transferIn->transfer_in_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Transfer in successfully updated.',
                'data' => new TransferInResource($transferIn)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(Request $request, $transfer_in_id)
    {
        $user = $request->user();
        if (!$user->canAction('delete_transfer_in')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->findOrFail($transfer_in_id);
        if ($transferIn->approved_scm_by_id || $transferIn->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out is already approved or rejected'
            ], 400);
        }

        $transferIn->transferInDetail()->delete();
        $transferIn->transferInAttachTrans()->delete();
        $transferIn->delete();

        return response()->json([
            'message' => 'Successfully deleted transfer in.'
        ]);
    }

    public function approveSCM(Request $request, $transfer_in_id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_scm_transfer_in')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->findOrFail($transfer_in_id);
        if ($transferIn->approved_scm_by_id || $transferIn->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out is already approved or rejected'
            ], 400);
        }
        try {
            $transferIn->update([
                'approved_scm_by_id' => $user->employee_id,
                'approved_scm_at' => now()
            ]);

            // Notify the user who created the transfer in
            if ($transferIn->createdBy) {
                $transferIn->createdBy->notify(new ApproveNotification(
                    $transferIn,
                    'Your transfer in has been approved by Supply Chain Management',
                    'Transfer In Approved',
                    '/api/transfer-ins/' . $transferIn->transfer_in_id,
                    ['approver_name' => $user->full_name, 'approval_level' => 'Supply Chain Management'],
                ));
            }

            $transferIn->load('createdBy');
    TaskController::removeApprovalTask($transferIn, 'Supply Chain Management');

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer In approved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to approve Transfer In',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reject(Request $request, $transfer_in_id)
    {
        $validated = $request->validate([
            'rejected_reason' => 'required|string'
        ]);

        $user = $request->user();
        if (!$user->canAction('rejected_transfer_in')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->findOrFail($transfer_in_id);
        if ($transferIn->approved_scm_by_id || $transferIn->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer In is already approved or rejected'
            ], 400);
        }

        try {
            $transferIn->update([
                'rejected_by_id' => $user->employee_id,
                'rejected_at' => now(),
                'rejected_reason' => $request->rejected_reason
            ]);

            if ($transferIn->createdBy) {
                $transferIn->createdBy->notify(new RejectNotification(
                    $transferIn,
                    'Your transfer in has been rejected by ' . ($user->position ? $user->position->position_name : ''),
                    'Transfer In Rejected',
                    '/api/transfer-ins/' . $transferIn->transfer_in_id,
                    ['rejected_by_name' => $user->full_name, 'rejected_level' => $user->position ? $user->position->position_name : '']
                ));
            }

            TaskController::removeApprovalTask($transferIn, 'Supply Chain Management');

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer In rejected successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to rejected Transfer In',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
