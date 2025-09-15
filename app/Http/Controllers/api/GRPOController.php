<?php

namespace App\Http\Controllers\api;

use App\Models\GRPO;
use App\Models\User;
use App\Models\Attachment;
use App\Models\GRPODetail;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\PurchaseOrder;
use App\Models\GRPOAttachTrans;
use Illuminate\Support\Facades\DB;
use App\Models\PurchaseOrderDetail;
use App\Http\Controllers\Controller;
use App\Http\Resources\GRPOResource;
use Illuminate\Support\Facades\Storage;
use App\Notifications\RejectNotification;
use App\Notifications\ApproveNotification;
use App\Http\Controllers\api\TaskController;

class GRPOController extends Controller
{
    public function index(Request $request)
    {
        $query = GRPO::with([
            'GRPODetail.item',
            'GRPOAttachTrans.attachment',
            'purchaseOrder',
            'expenseType',
            'shipperUser',
            'receiverUser',
            'createdBy',
            'approvedSCBy',
            'rejectedSCBy'
        ]);

        $user = $request->user()->load(['area', 'storeLocation']);
        $userAreaId = $user->area_id;
        $userStoreId = $user->store_location_id;
        $userAreaName = $user->area ? $user->area->area_name : null;

        // Apply area filtering based on user permissions and area
        if ($userAreaName !== 'All') {
            if ($user->canAction('approved_sc_grpo')) {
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
                $searchQuery->where('grpo_id', 'like', '%' . $search . '%')
                    ->orWhere('vendor_name', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%')
                    ->orWhereHas('createdBy', function ($userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('GRPODetail.item', function ($itemQuery) use ($search) {
                        $itemQuery->where('item_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('purchaseOrder', function ($poQuery) use ($search) {
                        $poQuery->where('purchase_order_id', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by receive_date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('receive_date', '>=', $request->start_date);
        }
        if ($request->has('end_date') && $request->end_date) {
            $query->where('receive_date', '<=', $request->end_date);
        }

        // Filter by vendor
        if ($request->has('vendor_code') && $request->vendor_code) {
            $query->where('vendor_code', $request->vendor_code);
        }

        // Filter by PO
        if ($request->has('purchase_order_id') && $request->purchase_order_id) {
            $query->where('purchase_order_id', $request->purchase_order_id);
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
        $grpos = $query->paginate($perPage);

        return response()->json([
            'data' => GRPOResource::collection($grpos),
            'pagination' => [
                'current_page' => $grpos->currentPage(),
                'last_page' => $grpos->lastPage(),
                'per_page' => $grpos->perPage(),
                'total' => $grpos->total(),
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $grpo = GRPO::with([
            'GRPODetail.item',
            'GRPOAttachTrans.attachment',
            'purchaseOrder',
            'expenseType',
            'shipperUser',
            'receiverUser',
            'createdBy',
            'approvedSCBy',
            'rejectedSCBy'
        ])->findOrFail($id);

        return new GRPOResource($grpo);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_grpo')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,purchase_order_id',
            'receive_date' => 'sometimes|date',
            'expense_type_id' => 'required|exists:expenses,expense_id',
            'shipper_user_id' => 'required|exists:users,employee_id',
            'notes' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.item_id' => 'required|exists:items,item_id',
            'details.*.quantity' => 'required|integer|min:1',
            'details.*.purchase_order_detail_id' => 'required|exists:purchase_order_details,purchase_order_detail_id',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        // Ambil data PO
        $po = PurchaseOrder::findOrFail($request->purchase_order_id);

        DB::beginTransaction();
        try {
            $grpo = GRPO::create([
                'purchase_order_id' => $po->purchase_order_id,
                'receive_date' => $request->receive_date ?? now(),
                'expense_type_id' => $request->expense_type_id,
                'shipper_user_id' => $request->shipper_user_id,
                'receiver_user_id' => $user->employee_id, // otomatis dari user login
                'vendor_code' => $po->vendor_code,
                'vendor_name' => $po->vendor_name,
                'notes' => $request->notes,
                'status' => 'pending',
                'created_by_id' => $user->employee_id,
                'created_at' => now(),
            ]);

            foreach ($request->details as $detail) {
                $poDetail = PurchaseOrderDetail::where('purchase_order_detail_id', $detail['purchase_order_detail_id'])
                    ->where('item_id', $detail['item_id'])
                    ->where('purchase_order_id', $request->purchase_order_id)
                    ->first();

                if (!$poDetail) {
                    DB::rollBack();
                    return response()->json(['message' => 'PO Detail not found for item'], 400);
                }

                // Cek remaining qty
                if ($poDetail->remaining_qty < $detail['quantity']) {
                    DB::rollBack();
                    return response()->json(['message' => 'Quantity melebihi remaining quantity PO'], 400);
                }

                // Buat GRPO Detail
                $uom = $poDetail->UoM; // atau $poDetail->item->uom->uom_name jika relasi sudah ada

                GRPODetail::create([
                    'grpo_id' => $grpo->grpo_id,
                    'item_id' => $detail['item_id'],
                    'quantity' => $detail['quantity'],
                    'remaining_qty' => $poDetail->remaining_qty - $detail['quantity'],
                    'UoM' => $uom,
                ]);

                // Update remaining_qty di PO Detail
                $poDetail->remaining_qty -= $detail['quantity'];
                $poDetail->save();
            }

            // Handle multiple attachment uploads
            if ($request->hasFile('attachment_files')) {
                $files = $request->file('attachment_files');
                foreach ($files as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $filename = 'grpo_' . $grpo->grpo_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $path = $file->storeAs('grpo', $filename, 'public');
                    $url = url('storage/' . $path);

                    $attachment = Attachment::create([
                        'attachment_name' => $filename,
                        'attachment_path' => $path,
                        'attachment_url' => $url,
                    ]);

                    GRPOAttachTrans::create([
                        'grpo_id' => $grpo->grpo_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            // Cek jika semua remaining_qty di PO Detail sudah 0, ubah status PO jadi completed
            $allZero = PurchaseOrderDetail::where('purchase_order_id', $po->purchase_order_id)
                ->where('remaining_qty', '>', 0)
                ->count() === 0;

            if ($allZero) {
                $po->status = 'completed';
                $po->save();
            }

            DB::commit();

            // Notify approvers by role and area (role: approved_sc_grpo)
            $areaIdForNotification = $grpo->createdBy ? $grpo->createdBy->area_id : $user->area_id;

            $approvers = User::whereHas('position.actions', function ($q) {
                $q->where('roles.role_name', 'approved_sc_grpo')
                    ->where('position_role_trans.is_allowed', true);
            })->where(function ($q) use ($areaIdForNotification) {
                // Approvers with Area "All" get all notifications
                $q->whereHas('area', function ($qa) {
                    $qa->where('area_name', 'All');
                })->orWhere('area_id', $areaIdForNotification);
            })->get();

            foreach ($approvers as $approver) {
                $approver->notify(new ApproveNotification(
                    $grpo,
                    'This GRPO need supply Change approval',
                    'GRPO Need Approval',
                    '/api/grpos/' . $grpo->grpo_id
                ));
            }
            $grpo->load('createdBy');
            TaskController::createApprovalTask($grpo, 'Supply Change', $grpo->due_date ?? null, $grpo->createdBy);
            return response()->json([
                'message' => 'GRPO created',
                'data' => new GRPOResource($grpo->fresh([
                    'GRPODetail.item',
                    'GRPOAttachTrans.attachment',
                    'purchaseOrder',
                    'expenseType',
                    'shipperUser',
                    'receiverUser',
                    'createdBy'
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
        if (!$user->canAction('edit_grpo')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grpo = GRPO::findOrFail($id);

        $validated = $request->validate([
            'receive_date' => 'sometimes|date',
            'expense_type_id' => 'sometimes|exists:expenses,expense_id',
            'shipper_user_id' => 'sometimes|exists:users,employee_id',
            'receiver_user_id' => 'sometimes|exists:users,employee_id',
            'vendor_code' => 'sometimes|string',
            'vendor_name' => 'sometimes|string',
            'notes' => 'nullable|string',
            'details' => 'sometimes|array|min:1',
            'details.*.item_id' => 'required_with:details|exists:items,item_id',
            'details.*.quantity' => 'required_with:details|integer|min:1',
            'details.*.purchase_order_detail_id' => 'required|exists:purchase_order_details,purchase_order_detail_id',
            'attachment_files' => 'nullable|array',
            'attachment_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        DB::beginTransaction();
        try {
            if ($request->has('receive_date')) $grpo->receive_date = $request->receive_date;
            if ($request->has('expense_type_id')) $grpo->expense_type_id = $request->expense_type_id;
            if ($request->has('shipper_user_id')) $grpo->shipper_user_id = $request->shipper_user_id;
            if ($request->has('receiver_user_id')) $grpo->receiver_user_id = $request->receiver_user_id;
            if ($request->has('vendor_code')) $grpo->vendor_code = $request->vendor_code;
            if ($request->has('vendor_name')) $grpo->vendor_name = $request->vendor_name;
            if ($request->has('notes')) $grpo->notes = $request->notes;
            $grpo->save();

            if ($request->has('details')) {
                // Hapus GRPO Detail lama
                foreach ($grpo->GRPODetail as $detail) {
                    // Kembalikan remaining_qty ke PO Detail
                    $poDetail = PurchaseOrderDetail::where('purchase_order_id', $grpo->purchase_order_id)
                        ->where('item_id', $detail->item_id)
                        ->first();
                    if ($poDetail) {
                        $poDetail->remaining_qty += $detail->quantity;
                        $poDetail->save();
                    }
                    $detail->delete();
                }

                // Insert GRPO Detail baru
                foreach ($request->details as $detail) {
                    $poDetail = PurchaseOrderDetail::where('purchase_order_detail_id', $detail['purchase_order_detail_id'])
                        ->where('item_id', $detail['item_id'])
                        ->where('purchase_order_id', $grpo->purchase_order_id)
                        ->first();

                    if (!$poDetail) {
                        DB::rollBack();
                        return response()->json(['message' => 'PO Detail not found for item'], 400);
                    }

                    if ($poDetail->remaining_qty < $detail['quantity']) {
                        DB::rollBack();
                        return response()->json(['message' => 'GRPO quantity exceeds remaining PO quantity'], 400);
                    }

                    $uom = $poDetail->UoM; // atau $poDetail->item->uom->uom_name jika relasi sudah ada

                    GRPODetail::create([
                        'grpo_id' => $grpo->grpo_id,
                        'item_id' => $detail['item_id'],
                        'quantity' => $detail['quantity'],
                        'remaining_qty' => $poDetail->remaining_qty - $detail['quantity'],
                        'UoM' => $uom,
                    ]);

                    $poDetail->remaining_qty -= $detail['quantity'];
                    $poDetail->save();
                }
            }

            // Handle multiple attachment uploads (replace all)
            if ($request->hasFile('attachment_files')) {
                $existingAttaches = $grpo->GRPOAttachTrans()->get();
                foreach ($existingAttaches as $grpoAttach) {
                    $attachment = $grpoAttach->attachment;
                    $grpoAttach->delete();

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
                    $filename = 'grpo_' . $grpo->grpo_id . '_' . time() . '_' . uniqid() . '.' . $ext;
                    $path = $file->storeAs('grpo', $filename, 'public');
                    $url = url('storage/' . $path);

                    $attachment = Attachment::create([
                        'attachment_name' => $filename,
                        'attachment_path' => $path,
                        'attachment_url' => $url,
                    ]);

                    GRPOAttachTrans::create([
                        'grpo_id' => $grpo->grpo_id,
                        'attachment_id' => $attachment->attachment_id
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'GRPO updated',
                'data' => new GRPOResource($grpo->fresh([
                    'GRPODetail.item',
                    'GRPOAttachTrans.attachment',
                    'purchaseOrder',
                    'expenseType',
                    'shipperUser',
                    'receiverUser',
                    'createdBy'
                ]))
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function approveSC(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('approved_sc_grpo')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grpo = GRPO::findOrFail($id);

        if ($grpo->status !== 'pending') {
            return response()->json(['message' => 'Only pending GRPO can be approved'], 400);
        }

        $grpo->update([
            'status' => 'approved',
            'approved_sc_by_id' => $user->employee_id,
            'approved_sc_at' => now(),
            'rejected_sc_by_id' => null,
            'rejected_sc_at' => null,
            'rejected_reason' => null,
        ]);

        // Notify the user who created the transfer out
        if ($grpo->createdBy) {
            $grpo->createdBy->notify(new ApproveNotification(
                $grpo,
                'Your GRPO has been approved by Supply Change',
                'GRPO Approved',
                '/api/grpos/' . $grpo->grpo_id,
                ['approver_name' => $user->full_name, 'approval_level' => 'Supply Change'],
            ));
        }
        $grpo->load('createdBy');
        TaskController::removeApprovalTask($grpo, 'Supply Change');
        // Jika ada approval berikutnya, tambahkan createApprovalTask untuk step berikutnya

        return response()->json([
            'message' => 'GRPO approved by Supply Change',
            'data' => new GRPOResource($grpo->fresh([
                'GRPODetail.item',
                'GRPOAttachTrans.attachment',
                'purchaseOrder',
                'expenseType',
                'shipperUser',
                'receiverUser',
                'createdBy',
                'approvedSCBy'
            ]))
        ]);
    }

    public function reject(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('rejected_sc_grpo')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grpo = GRPO::findOrFail($id);

        if ($grpo->status !== 'pending') {
            return response()->json(['message' => 'Only pending GRPO can be rejected'], 400);
        }

        $validated = $request->validate([
            'rejected_reason' => 'required|string'
        ]);

        $grpo->update([
            'status' => 'rejected',
            'rejected_sc_by_id' => $user->employee_id,
            'rejected_sc_at' => now(),
            'rejected_reason' => $request->rejected_reason,
            'approved_sc_by_id' => null,
            'approved_sc_at' => null,
        ]);

        if ($grpo->createdBy) {
            $grpo->createdBy->notify(new RejectNotification(
                $grpo,
                'Your grpo has been rejected by ' . ($user->position ? $user->position->position_name : ''),
                'GRPO Rejected',
                '/api/grpos/' . $grpo->grpo_id,
                ['rejected_by_name' => $user->full_name, 'rejected_level' => $user->position ? $user->position->position_name : '']
            ));
        }
        TaskController::removeApprovalTask($grpo, 'Supply Change');

        return response()->json([
            'message' => 'GRPO rejected',
            'data' => new GRPOResource($grpo->fresh([
                'GRPODetail.item',
                'GRPOAttachTrans.attachment',
                'purchaseOrder',
                'expenseType',
                'shipperUser',
                'receiverUser',
                'createdBy',
                'rejectedSCBy'
            ]))
        ]);
    }
}
