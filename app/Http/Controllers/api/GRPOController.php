<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GRPOResource;
use App\Models\GRPO;
use App\Models\GRPODetail;
use App\Models\GRPOAttachTrans;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class GRPOController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('grpo_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grpos = GRPO::with([
            'GRPODetail.item',
            'GRPOAttachTrans.attachment',
            'purchaseOrder',
            'expenseType',
            'shipperUser',
            'receiverUser',
            'createdBy',
            'approvedSCBy',
            'rejectedSCBy'
        ])->get();

        return GRPOResource::collection($grpos);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('grpo_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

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
        if (!$user->canAction('grpo_create')) {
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
            'attachment_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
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

            // Handle attachment
            if ($request->hasFile('attachment_file')) {
                $file = $request->file('attachment_file');
                $ext = $file->getClientOriginalExtension();
                $filename = 'grpo_' . $grpo->grpo_id . '_' . time() . '.' . $ext;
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

            // Cek jika semua remaining_qty di PO Detail sudah 0, ubah status PO jadi completed
            $allZero = PurchaseOrderDetail::where('purchase_order_id', $po->purchase_order_id)
                ->where('remaining_qty', '>', 0)
                ->count() === 0;

            if ($allZero) {
                $po->status = 'completed';
                $po->save();
            }

            DB::commit();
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
        if (!$user->canAction('grpo_edit')) {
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
            'attachment_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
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

            // Handle attachment upload (replace)
            if ($request->hasFile('attachment_file')) {
                $grpoAttach = $grpo->GRPOAttachTrans()->first();
                if ($grpoAttach) {
                    $attachment = $grpoAttach->attachment;
                    if ($attachment) {
                        $attachment->delete();
                    }
                    $grpoAttach->delete();
                }
                $file = $request->file('attachment_file');
                $ext = $file->getClientOriginalExtension();
                $filename = 'grpo_' . $grpo->grpo_id . '_' . time() . '.' . $ext;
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
        if (!$user->canAction('approve_grpo_sc')) {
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

        return response()->json([
            'message' => 'GRPO approved by Supply Chain',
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
        if (!$user->canAction('reject_grpo_sc')) {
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
