<?php

namespace App\Http\Controllers\api;

use App\Models\Attachment;
use App\Models\TransferIn;
use App\Models\TransferOut;
use Illuminate\Http\Request;
use App\Models\StoreLocation;
use App\Models\TOAttachTrans;
use App\Models\TransferInDetail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\TransferInResource;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\TransferOutResource;
use App\Models\TIAttachTrans;
use App\Models\TransferOutDetail;
use Exception;

class TransferInController extends Controller
{
    public function index()
    {
        $transferIn = TransferIn::with(['transferInDetail', 'transferInAttachTrans'])->get();
        return response()->json([
            'data' => TransferInResource::collection($transferIn)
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
            'attachment_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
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

            // Handle attachment if provided
            if ($request->hasFile('attachment_file')) {
                $file = $request->file('attachment_file');
                $ext = $file->getClientOriginalExtension();
                $fileName = 'transfer_in_' . $transferIn->transfer_in_id . '_' . time() . '.' . $ext;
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

            $transferOut = TransferOut::where('transfer_out_id', $request->transfer_out_id)->first();
            $transferOut->update([
                'isTransfer_in' => true
            ]);

            DB::commit();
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
            'attachment_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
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

            // Handle new attachment if provided
            if ($request->hasFile('attachment_file')) {
                // Delete existing attachment
                $existingAttachment = TIAttachTrans::where('transfer_in_id', $transferIn->transfer_in_id)->first();
                if ($existingAttachment) {
                    $attachment = Attachment::find($existingAttachment->attachment_id);
                    if ($attachment) {
                        Storage::disk('public')->delete($attachment->attachment_path);
                        $attachment->delete();
                    }
                    $existingAttachment->delete();
                }

                // Upload new attachment
                $file = $request->file('attachment_file');
                $ext = $file->getClientOriginalExtension();
                $fileName = 'transfer_in_' . $transferIn->transfer_in_id . '_' . time() . '.' . $ext;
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

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out approved successfully'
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
        $user = $request->user();
        if (!$user->canAction('rejected_transfer_in')) {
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
                'rejected_by_id' => $user->employee_id,
                'rejected_at' => now()
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Transfer Out rejected successfully'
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
