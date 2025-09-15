<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransferOutResource;
use App\Models\TransferOut;
use App\Models\TransferOutDetail;
use App\Models\TOAttachTrans;
use App\Models\Attachment;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ApproveNotification;
use App\Notifications\RejectNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\api\TaskController;
use Exception;

class TransferOutController extends Controller
{
    public function index(Request $request)
    {
        $query = TransferOut::with(['transferOutDetail', 'transferOutAttachTrans', 'sourceLocation', 'destinationLocation', 'createdBy']);

        $user = $request->user()->load(['area', 'storeLocation']);
        // Get the area_id from user's direct area_id or from store_location->area_id
        $userAreaId = $user->area_id;
        $userStoreId = $user->store_location_id;

        // Check if user has area with area_name 'All' - if so, show all material requests
        $userAreaName = $user->area ? $user->area->area_name : null;

        // Apply area filtering based on user permissions and area
        if ($userAreaName !== 'All') {
            if ($user->canAction('approved_am_transfer_out')) {
                // Area Manager can see direct purchases from users in their area
                $query->whereHas('createdBy', function ($subQuery) use ($userAreaId) {
                    $subQuery->where(function ($areaQuery) use ($userAreaId) {
                        // Check if created_by user has direct area_id that matches
                        $areaQuery->where('area_id', $userAreaId);
                    });
                });
            } else {
                // Regular user can only see direct purchases from their store location
                $query->whereHas('createdBy', function ($subQuery) use ($userStoreId) {
                    $subQuery->where('store_location_id', $userStoreId);
                });
            }
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('transfer_out_id', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('sourceLocation', function ($sourceQuery) use ($search) {
                        $sourceQuery->where('store_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('destinationLocation', function ($destQuery) use ($search) {
                        $destQuery->where('store_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('approvedAreaManagerBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('rejectedBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by transfer date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('transfer_date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('transfer_date', '<=', $request->end_date);
        }

        // Filter by source location
        if ($request->has('store_source_loc_id') && $request->store_source_loc_id) {
            $query->where('store_source_loc_id', $request->store_source_loc_id);
        }

        // Filter by destination location
        if ($request->has('store_dest_loc_id') && $request->store_dest_loc_id) {
            $query->where('store_dest_loc_id', $request->store_dest_loc_id);
        }

        // Filter by created by
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
        }

        // Filter by approval status
        if ($request->has('approval_status')) {
            if ($request->approval_status === 'approved') {
                $query->whereNotNull('approved_am_by_id');
            } elseif ($request->approval_status === 'rejected') {
                $query->whereNotNull('rejected_by_id');
            } elseif ($request->approval_status === 'pending') {
                $query->whereNull('approved_am_by_id')->whereNull('rejected_by_id');
            }
        }

        // Filter by created date range
        if ($request->has('created_start_date') && $request->created_start_date) {
            $query->where('created_at', '>=', $request->created_start_date);
        }

        if ($request->has('created_end_date') && $request->created_end_date) {
            $query->where('created_at', '<=', $request->created_end_date);
        }

        // Filter by approved date range
        if ($request->has('approved_start_date') && $request->approved_start_date) {
            $query->where('approved_am_at', '>=', $request->approved_start_date);
        }

        if ($request->has('approved_end_date') && $request->approved_end_date) {
            $query->where('approved_am_at', '<=', $request->approved_end_date);
        }

        // Filter by rejected date range
        if ($request->has('rejected_start_date') && $request->rejected_start_date) {
            $query->where('rejected_at', '>=', $request->rejected_start_date);
        }

        if ($request->has('rejected_end_date') && $request->rejected_end_date) {
            $query->where('rejected_at', '<=', $request->rejected_end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $transferOut = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => TransferOutResource::collection($transferOut),
            'pagination' => [
                'current_page' => $transferOut->currentPage(),
                'last_page' => $transferOut->lastPage(),
                'per_page' => $transferOut->perPage(),
                'total' => $transferOut->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'store_source_loc_id' => 'required|exists:store_location,store_location_id',
            'store_dest_loc_id' => 'required|exists:store_location,store_location_id',
            'notes' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.transfer_qty' => 'required|integer|min:1',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        $user = $request->user();
        if (!$user->canAction('create_transfer_out')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }

        DB::beginTransaction();
        try {
            // Create TransferOut
            $transferOut = TransferOut::create([
                'transfer_date' => $request->transfer_date,
                'store_source_loc_id' => $request->store_source_loc_id,
                'store_dest_loc_id' => $request->store_dest_loc_id,
                'notes' => $request->notes,
                'created_by_id' => $user->employee_id,
                'created_at' => now(),
                'isTransfer_in' => false
            ]);

            // Create TransferOutDetails
            foreach ($request->details as $detail) {
                TransferOutDetail::create([
                    'transfer_out_id' => $transferOut->transfer_out_id,
                    'item_id' => $detail['item_id'],
                    'transfer_qty' => $detail['transfer_qty']
                ]);
            }

            // Handle multiple attachment uploads if provided
            if ($request->hasFile('attachment_files')) {
                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $fileName = 'transfer_out_' . $transferOut->transfer_out_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $filePath = $file->storeAs('attachments/transfer_out', $fileName, 'public');

                    $attachment = Attachment::create([
                        'attachment_name' => $fileName,
                        'attachment_path' => $filePath,
                        'attachment_url' => Storage::url($filePath)
                    ]);

                    TOAttachTrans::create([
                        'transfer_out_id' => $transferOut->transfer_out_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            DB::commit();

            $transferOut->load(['transferOutDetail', 'transferOutAttachTrans', 'sourceLocation', 'destinationLocation', 'createdBy']);

            // Notify approvers by role and area (role: approved_am_material_request)
            $areaIdForNotification = $transferOut->createdBy ? $transferOut->createdBy->area_id : $user->area_id;

            $approvers = User::whereHas('position.actions', function ($q) {
                $q->where('roles.role_name', 'approved_am_transfer_out')
                    ->where('position_role_trans.is_allowed', true);
            })->where(function ($q) use ($areaIdForNotification) {
                // Approvers with Area "All" get all notifications
                $q->whereHas('area', function ($qa) {
                    $qa->where('area_name', 'All');
                })->orWhere('area_id', $areaIdForNotification);
            })->get();

            foreach ($approvers as $approver) {
                $approver->notify(new ApproveNotification(
                    $transferOut,
                    'This transfer out need area manager approval',
                    'Transfer Out Need Approval',
                    '/api/transfer-outs/' . $transferOut->transfer_out_id
                ));
            }

            $transferOut->load('createdBy');
    TaskController::createApprovalTask($transferOut, 'Area Manager', $transferOut->due_date ?? null, $transferOut->createdBy);

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out created successfully',
                'data' => new TransferOutResource($transferOut)
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create Transfer Out',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($transfer_out_id)
    {
        $transferOut = TransferOut::with([
            'transferOutDetail',
            'transferOutAttachTrans.attachment',
            'sourceLocation',
            'destinationLocation',
            'createdBy',
            'approvedAreaManagerBy',
            'rejectedBy'
        ])->findOrFail($transfer_out_id);

        if (!$transferOut) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => new TransferOutResource($transferOut)
        ]);
    }

    public function update(Request $request, $id)
    {
        $transferOut = TransferOut::find($id);

        if (!$transferOut) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'transfer_date' => 'sometimes|required|date',
            'store_source_loc_id' => 'sometimes|required|exists:store_location,store_location_id',
            'store_dest_loc_id' => 'sometimes|required|exists:store_location,store_location_id',
            'notes' => 'nullable|string|max:500',
            'details' => 'sometimes|required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.transfer_qty' => 'required|integer|min:1',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        if (!$user->canAction('edit_transfer_out')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }

        // Check if transfer out is already approved/rejected
        if ($transferOut->approved_am_by_id || $transferOut->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot update approved or rejected Transfer Out'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Update TransferOut
            $transferOut->update([
                'transfer_date' => $request->transfer_date ?? $transferOut->transfer_date,
                'store_source_loc_id' => $request->store_source_loc_id ?? $transferOut->store_source_loc_id,
                'store_dest_loc_id' => $request->store_dest_loc_id ?? $transferOut->store_dest_loc_id,
                'notes' => $request->notes ?? $transferOut->notes,
                'updated_at' => now()
            ]);

            // Update details if provided
            if ($request->has('details')) {
                // Delete existing details
                TransferOutDetail::where('transfer_out_id', $transferOut->transfer_out_id)->delete();

                // Create new details
                foreach ($request->details as $detail) {
                    TransferOutDetail::create([
                        'transfer_out_id' => $transferOut->transfer_out_id,
                        'item_id' => $detail['item_id'],
                        'transfer_qty' => $detail['transfer_qty']
                    ]);
                }
            }

            // Handle multiple attachment uploads (replace all)
            if ($request->hasFile('attachment_files')) {
                $existingAttachments = TOAttachTrans::where('transfer_out_id', $transferOut->transfer_out_id)->get();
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
                    $fileName = 'transfer_out_' . $transferOut->transfer_out_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $filePath = $file->storeAs('attachments/transfer_out', $fileName, 'public');

                    $attachment = Attachment::create([
                        'attachment_name' => $fileName,
                        'attachment_path' => $filePath,
                        'attachment_url' => Storage::url($filePath)
                    ]);

                    TOAttachTrans::create([
                        'transfer_out_id' => $transferOut->transfer_out_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            DB::commit();

            $transferOut->load(['transferOutDetail', 'transferOutAttachTrans', 'sourceLocation', 'destinationLocation', 'createdBy']);

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out updated successfully',
                'data' => new TransferOutResource($transferOut)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update Transfer Out',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, $transfer_out_id)
    {
        $transferOut = TransferOut::find($transfer_out_id);
        $user = $request->user();
        if (!$user->canAction('delete_transfer_out')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }


        if (!$transferOut) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out not found'
            ], 404);
        }

        // Check if transfer out is already approved/rejected
        if ($transferOut->approved_am_by_id || $transferOut->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete approved or rejected Transfer Out'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Delete attachment file if exists
            $attachmentTrans = TOAttachTrans::where('transfer_out_id', $transferOut->transfer_out_id)->first();
            if ($attachmentTrans) {
                $attachment = Attachment::find($attachmentTrans->attachment_id);
                if ($attachment) {
                    Storage::disk('public')->delete($attachment->attachment_path);
                    $attachment->delete();
                }
                $attachmentTrans->delete();
            }

            // Delete details
            TransferOutDetail::where('transfer_out_id', $transferOut->transfer_out_id)->delete();

            // Delete transfer out
            $transferOut->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out deleted successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete Transfer Out',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function approveAreaManager(Request $request, $transfer_out_id)
    {
        $transferOut = TransferOut::find($transfer_out_id);

        if (!$transferOut) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out not found'
            ], 404);
        }

        $user = $request->user();
        if (!$user->canAction('approved_am_transfer_out')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to approve'
            ], 401);
        }

        if ($transferOut->approved_am_by_id || $transferOut->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out is already approved or rejected'
            ], 400);
        }

        try {
            $transferOut->update([
                'approved_am_by_id' => $user->employee_id,
                'approved_am_at' => now()
            ]);

            // Notify the user who created the transfer out
            if ($transferOut->createdBy) {
                $transferOut->createdBy->notify(new ApproveNotification(
                    $transferOut,
                    'Your transfer out has been approved by Area Manager',
                    'Transfer Out Approved',
                    '/api/transfer-outs/' . $transferOut->transfer_out_id,
                    ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager'],
                ));
            }

            $transferOut->load('createdBy');
    TaskController::removeApprovalTask($transferOut, 'Area Manager');

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out approved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to approve Transfer Out',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reject(Request $request, $transfer_out_id)
    {
        $transferOut = TransferOut::find($transfer_out_id);

        if (!$transferOut) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out not found'
            ], 404);
        }

        $user = $request->user();
        if (!$user->canAction('rejected_transfer_out')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to reject'
            ], 401);
        }

        if ($transferOut->approved_am_by_id || $transferOut->rejected_by_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer Out is already approved or rejected'
            ], 400);
        }

        try {
            $transferOut->update([
                'rejected_by_id' => $user->employee_id,
                'rejected_at' => now()
            ]);

            if ($transferOut->createdBy) {
                $transferOut->createdBy->notify(new RejectNotification(
                    $transferOut,
                    'Your transfer out has been rejected by ' . ($user->position ? $user->position->position_name : ''),
                    'Transfer Out Rejected',
                    '/api/transfer-outs/' . $transferOut->transfer_out_id,
                    ['rejected_by_name' => $user->full_name, 'rejected_level' => $user->position ? $user->position->position_name : '']
                ));
            }

            TaskController::removeApprovalTask($transferOut, 'Area Manager');

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out rejected successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to reject Transfer Out',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
