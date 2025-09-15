<?php

namespace App\Http\Controllers\api;

use App\Models\User;
use App\Models\Attachment;
use Illuminate\Http\Request;
use App\Models\DirAttachTrans;
use App\Models\DirectPurchase;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\DirectPurchaseDetail;
use Illuminate\Support\Facades\Storage;
use App\Notifications\RejectNotification;
use App\Notifications\ApproveNotification;
use App\Http\Resources\DirectPurchaseResource;
use App\Http\Controllers\api\TaskController;

class DirectPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = DirectPurchase::with([
            'directPurchaseDetail.item.itemUoMTypeTrans.uom',
            'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
            'dirAttachTrans.attachment',
            'expense',
            'storeLocation',
            'createdBy',
            'rejectedBy'
        ]);

        $user = $request->user()->load(['area', 'storeLocation']);
        // Get the area_id from user's direct area_id or from store_location->area_id
        $userAreaId = $user->area_id;
        $userStoreId = $user->store_location_id;

        // Check if user has area with area_name 'All' - if so, show all material requests
        $userAreaName = $user->area ? $user->area->area_name : null;

        // Apply area filtering based on user permissions and area
        if ($userAreaName !== 'All') {
            if ($user->canAction('approved_am_direct_purchase')) {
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
        } else {
            if ($user->canAction('approved_scm_direct_purchase')) {
                $query->where('approved_am_by_id', '!=', null);
            } elseif ($user->canAction('approved_acc_direct_purchase')) {
                $query->where('approved_scm_by_id', '!=', null);
            }
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('direct_purchase_id', 'like', '%' . $search . '%')
                    ->orWhere('purchase_store_name', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('expense', function ($expenseQuery) use ($search) {
                        $expenseQuery->where('expense_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by purchase date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('purchase_date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('purchase_date', '<=', $request->end_date);
        }

        // Filter by store location
        if ($request->has('store_id') && $request->store_id) {
            $query->where('store_id', $request->store_id);
        }

        // Filter by expense
        if ($request->has('expense_id') && $request->expense_id) {
            $query->where('expense_id', $request->expense_id);
        }

        // Filter by created by
        if ($request->has('created_by_id') && $request->created_by_id) {
            $query->where('created_by_id', $request->created_by_id);
        }

        // Filter by total amount range
        if ($request->has('min_total') && $request->min_total) {
            $query->where('total_dir_purch', '>=', $request->min_total);
        }

        if ($request->has('max_total') && $request->max_total) {
            $query->where('total_dir_purch', '<=', $request->max_total);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $directPurchases = $query->paginate($perPage);

        return response()->json([
            'data' => DirectPurchaseResource::collection($directPurchases),
            'pagination' => [
                'current_page' => $directPurchases->currentPage(),
                'last_page' => $directPurchases->lastPage(),
                'per_page' => $directPurchases->perPage(),
                'total' => $directPurchases->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'purchase_store_name' => 'required|string',
            'expense_id' => 'required|exists:expenses,expense_id',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
            'details.*.item_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'nullable|file|mimes:jpg,jpeg,png|max:5120'
        ]);

        DB::beginTransaction();
        try {
            $store_id = $user->store_location_id;
            $purchase_date = now();

            $directPurchase = DirectPurchase::create([
                'purchase_date' => $purchase_date,
                'purchase_store_name' => $request->purchase_store_name,
                'expense_id' => $request->expense_id,
                'store_id' => $store_id,
                'created_by_id' => $user->employee_id,
                'notes' => $request->notes,
                'status' => 'pending',
                'isInterface' => false,
            ]);

            $total = 0;
            foreach ($request->details as $detail) {
                $item_total_price = $detail['quantity'] * $detail['item_price'];
                DirectPurchaseDetail::create([
                    'direct_purchase_id' => $directPurchase->direct_purchase_id,
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity'],
                    'item_price' => $detail['item_price'],
                    'item_total_price' => $item_total_price,
                ]);
                $total += $item_total_price;
            }

            $directPurchase->total_dir_purch = $total;
            $directPurchase->save();

            // Handle multiple attachment uploads
            if ($request->hasFile('attachment_files')) {
                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $filename = 'direct_purchase_' . $directPurchase->direct_purchase_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $path = $file->storeAs('direct-purchase', $filename, 'public');
                    $url = url('storage/' . $path);

                    $attachment = Attachment::create([
                        'attachment_name' => $filename,
                        'attachment_path' => $path,
                        'attachment_url' => $url,
                    ]);

                    DirAttachTrans::create([
                        'direct_purchase_id' => $directPurchase->direct_purchase_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            DB::commit();

            // Notify approvers by role and area (role: approved_am_material_request)
            $areaIdForNotification = $directPurchase->createdBy ? $directPurchase->createdBy->area_id : $user->area_id;

            $approvers = User::whereHas('position.actions', function ($q) {
                $q->where('roles.role_name', 'approved_am_direct_purchase')
                    ->where('position_role_trans.is_allowed', true);
            })->where(function ($q) use ($areaIdForNotification) {
                // Approvers with Area "All" get all notifications
                $q->whereHas('area', function ($qa) {
                    $qa->where('area_name', 'All');
                })->orWhere('area_id', $areaIdForNotification);
            })->get();

            foreach ($approvers as $approver) {
                $approver->notify(new ApproveNotification(
                    $directPurchase,
                    'This direct purchase need area manager approval',
                    'Direct Purchase Need Approval',
                    '/api/direct-purchases/' . $directPurchase->direct_purchase_id
                ));
            }

            $directPurchase->load('createdBy'); // pastikan relasi sudah di-load
            TaskController::createApprovalTask($directPurchase, 'Area Manager', null, $directPurchase->createdBy);

            return response()->json([
                'message' => 'Direct purchase created',
                'data' => new DirectPurchaseResource($directPurchase->fresh([
                    'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                    'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                    'dirAttachTrans.attachment',
                    'expense',
                    'storeLocation',
                    'createdBy',
                    'rejectedBy'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($direct_purchase_id)
    {
        $directPurchase = DirectPurchase::with([
            'directPurchaseDetail.item.itemUoMTypeTrans.uom',
            'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
            'dirAttachTrans.attachment',
            'expense',
            'storeLocation',
            'createdBy',
            'rejectedBy'
        ])->findOrFail($direct_purchase_id);

        return response()->json([
            'data' => new DirectPurchaseResource($directPurchase)
        ]);
    }

    public function approveAM(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_am_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $directPurchase = DirectPurchase::findOrFail($id);

        if ($directPurchase->status !== 'pending') {
            return response()->json(['message' => 'Not allowed'], 400);
        }

        $directPurchase->update([
            'status' => 'approved_am',
            'approved_am_by_id' => $user->employee_id,
            'approved_am_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
        ]);
        // Notify the user who created the transfer out
        if ($directPurchase->createdBy) {
            $directPurchase->createdBy->notify(new ApproveNotification(
                $directPurchase,
                'Your direct purchase has been approved by Area Manager',
                'Direct Purchase Approved',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager'],
            ));
        }

        // Notify approvers by role and area (role: approved_scm_direct_purchase)
        $areaIdForNotification = $directPurchase->createdBy ? $directPurchase->createdBy->area_id : $user->area_id;

        $approvers = User::whereHas('position.actions', function ($q) {
            $q->where('roles.role_name', 'approved_scm_direct_purchase')
                ->where('position_role_trans.is_allowed', true);
        })->where(function ($q) use ($areaIdForNotification) {
            // Approvers with Area "All" get all notifications
            $q->whereHas('area', function ($qa) {
                $qa->where('area_name', 'All');
            })->orWhere('area_id', $areaIdForNotification);
        })->get();

        foreach ($approvers as $approver) {
            $approver->notify(new ApproveNotification(
                $directPurchase,
                'This direct purchase need supply chain management approval',
                'Direct Purchase Need Supply Chain Management Approval',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id
            ));
        }

        $directPurchase->load('createdBy');
        // Hapus task approval untuk Area Manager yang sudah selesai
        TaskController::removeApprovalTask($directPurchase, 'Area Manager');
        // Buat task approval untuk Accounting
        TaskController::createApprovalTask($directPurchase, 'Supply Chain Management', null, $directPurchase->createdBy);

        return response()->json([
            'message' => 'Approved by Area Manager',
            'data' => new DirectPurchaseResource($directPurchase->fresh([
                'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                'dirAttachTrans.attachment',
                'expense',
                'storeLocation',
                'createdBy'
            ]))
        ]);
    }

    public function approveSCM(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_scm_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $directPurchase = DirectPurchase::findOrFail($id);

        if ($directPurchase->status !== 'approved_am') {
            return response()->json(['message' => 'Not allowed'], 400);
        }

        $directPurchase->update([
            'status' => 'approved_scm',
            'approved_scm_by_id' => $user->employee_id,
            'approved_scm_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
        ]);

        // Notify the user who created the transfer out
        if ($directPurchase->createdBy) {
            $directPurchase->createdBy->notify(new ApproveNotification(
                $directPurchase,
                'Your direct purchase has been approved by Supply Chain Management',
                'Direct Purchase Approved',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager'],
            ));
        }

        // Notify approvers by role and area (role: approved_acc_direct_purchase)
        $areaIdForNotification = $directPurchase->createdBy ? $directPurchase->createdBy->area_id : $user->area_id;

        $approvers = User::whereHas('position.actions', function ($q) {
            $q->where('roles.role_name', 'approved_acc_direct_purchase')
                ->where('position_role_trans.is_allowed', true);
        })->where(function ($q) use ($areaIdForNotification) {
            // Approvers with Area "All" get all notifications
            $q->whereHas('area', function ($qa) {
                $qa->where('area_name', 'All');
            })->orWhere('area_id', $areaIdForNotification);
        })->get();

        foreach ($approvers as $approver) {
            $approver->notify(new ApproveNotification(
                $directPurchase,
                'This direct purchase need accounting approval',
                'Direct Purchase Need Accounting Approval',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id
            ));
        }

        $directPurchase->load('createdBy');
        // Hapus task approval untuk Area Manager yang sudah selesai
        TaskController::removeApprovalTask($directPurchase, 'Supply Chain Management');
        // Buat task approval untuk Accounting
        TaskController::createApprovalTask($directPurchase, 'Accounting', null, $directPurchase->createdBy);

        return response()->json([
            'message' => 'Approved by SCM',
            'data' => new DirectPurchaseResource($directPurchase->fresh([
                'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                'dirAttachTrans.attachment',
                'expense',
                'storeLocation',
                'createdBy'
            ]))
        ]);
    }

    public function approveACC(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_acc_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $directPurchase = DirectPurchase::findOrFail($id);

        if ($directPurchase->status !== 'approved_scm') {
            return response()->json(['message' => 'Not allowed'], 400);
        }

        $directPurchase->update([
            'status' => 'approved',
            'approved_acc_by_id' => $user->employee_id,
            'approved_acc_at' => now(),
            'isInterface' => true,
            'rejected_by_id' => null,
            'rejected_at' => null,
        ]);

        // Notify the user who created the direct purchase
        if ($directPurchase->createdBy) {
            $directPurchase->createdBy->notify(new ApproveNotification(
                $directPurchase,
                'Your direct purchase has been approved by Accounting',
                'Direct Purchase Approved',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Area Manager'],
            ));
        }

        TaskController::removeApprovalTask($directPurchase, 'Accounting');

        return response()->json([
            'message' => 'Approved by ACC (Final)',
            'data' => new DirectPurchaseResource($directPurchase->fresh([
                'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                'dirAttachTrans.attachment',
                'expense',
                'storeLocation',
                'createdBy'
            ]))
        ]);
    }

    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'rejected_reason' => 'required|string'
        ]);

        $user = $request->user();
        if (!$user->canAction('rejected_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $directPurchase = DirectPurchase::findOrFail($id);

        // Hanya bisa reject jika status belum approved final
        if (in_array($directPurchase->status, ['approved'])) {
            return response()->json(['message' => 'Not allowed'], 400);
        }

        $directPurchase->update([
            'status' => 'reject',
            'rejected_by_id' => $user->employee_id,
            'rejected_at' => now(),
            'rejected_reason' => $validated['rejected_reason'],
        ]);

        if ($directPurchase->createdBy) {
            $directPurchase->createdBy->notify(new RejectNotification(
                $directPurchase,
                'Your direct purchase has been rejected by ' . ($user->position ? $user->position->position_name : ''),
                'Direct Purchase Rejected',
                '/api/direct-purchases/' . $directPurchase->direct_purchase_id,
                ['rejected_by_name' => $user->full_name, 'rejected_level' => $user->position ? $user->position->position_name : '']
            ));
        }

        TaskController::removeApprovalTask($directPurchase, 'Area Manager');
        TaskController::removeApprovalTask($directPurchase, 'Supply Chain Management');
        TaskController::removeApprovalTask($directPurchase, 'Accounting');

        return response()->json([
            'message' => 'Direct purchase rejected',
            'data' => new DirectPurchaseResource($directPurchase->fresh([
                'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                'dirAttachTrans.attachment',
                'expense',
                'storeLocation',
                'createdBy'
            ]))
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('edit_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $directPurchase = DirectPurchase::findOrFail($id);

        // Hanya bisa update jika status masih pending
        if (!in_array($directPurchase->status, ['pending'])) {
            return response()->json(['message' => 'Cannot update, status is not pending'], 400);
        }

        $validated = $request->validate([
            'purchase_store_name' => 'sometimes|required|string',
            'expense_id' => 'sometimes|required|exists:expenses,expense_id',
            'details' => 'sometimes|array|min:1',
            'details.*.item_id' => 'required_with:details|exists:items,item_id',
            'details.*.quantity' => 'required_with:details|integer|min:1',
            'details.*.item_price' => 'required_with:details|numeric|min:0',
            'notes' => 'nullable|string',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png|max:5120'
        ]);

        DB::beginTransaction();
        try {
            if ($request->has('purchase_store_name')) {
                $directPurchase->purchase_store_name = $request->purchase_store_name;
            }
            if ($request->has('expense_id')) {
                $directPurchase->expense_id = $request->expense_id;
            }
            if ($request->has('notes')) {
                $directPurchase->notes = $request->notes;
            }

            // Update details jika ada
            $total = 0;
            if ($request->has('details')) {
                DirectPurchaseDetail::where('direct_purchase_id', $directPurchase->direct_purchase_id)->delete();
                foreach ($request->details as $detail) {
                    $item_total_price = $detail['quantity'] * $detail['item_price'];
                    DirectPurchaseDetail::create([
                        'direct_purchase_id' => $directPurchase->direct_purchase_id,
                        'item_id' => $detail['item_id'],
                        'quantity' => $detail['quantity'],
                        'item_price' => $detail['item_price'],
                        'item_total_price' => $item_total_price,
                    ]);
                    $total += $item_total_price;
                }
                $directPurchase->total_dir_purch = $total;
            }

            // Handle multiple attachment uploads (replace all)
            if ($request->hasFile('attachment_files')) {
                $dirAttaches = $directPurchase->dirAttachTrans;
                foreach ($dirAttaches as $dirAttach) {
                    $attachment = $dirAttach->attachment;
                    $dirAttach->delete();

                    if ($attachment) {
                        if ($attachment->attachment_path && Storage::disk('public')->exists($attachment->attachment_path)) {
                            Storage::disk('public')->delete($attachment->attachment_path);
                        }
                        $attachment->delete();
                    }
                }

                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $filename = 'direct_purchase_' . $directPurchase->direct_purchase_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $path = $file->storeAs('direct-purchase', $filename, 'public');
                    $url = url('storage/' . $path);

                    $attachment = Attachment::create([
                        'attachment_name' => $filename,
                        'attachment_path' => $path,
                        'attachment_url' => $url,
                    ]);

                    DirAttachTrans::create([
                        'direct_purchase_id' => $directPurchase->direct_purchase_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            $directPurchase->save();
            DB::commit();

            return response()->json([
                'message' => 'Direct purchase updated',
                'data' => new DirectPurchaseResource($directPurchase->fresh([
                    'directPurchaseDetail.item.itemUoMTypeTrans.uom',
                    'directPurchaseDetail.item.itemUoMTypeTrans.transactionType',
                    'dirAttachTrans.attachment',
                    'expense',
                    'storeLocation',
                    'createdBy',
                    'rejectedBy'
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
        if (!$user->canAction('delete_direct_purchase')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $directPurchase = DirectPurchase::findOrFail($id);

        if ($directPurchase->status !== 'reject') {
            return response()->json(['message' => 'Can only delete if status is reject'], 400);
        }

        DB::beginTransaction();
        try {
            // Hapus detail
            DirectPurchaseDetail::where('direct_purchase_id', $directPurchase->direct_purchase_id)->delete();
            // Hapus semua attachments
            $dirAttaches = $directPurchase->dirAttachTrans;
            foreach ($dirAttaches as $dirAttach) {
                $attachment = $dirAttach->attachment;
                if ($attachment) {
                    $attachment->delete();
                }
                $dirAttach->delete();
            }
            $directPurchase->delete();

            DB::commit();
            return response()->json(['message' => 'Direct purchase deleted']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }
}
