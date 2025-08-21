<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferInResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transfer_in_id' => $this->transfer_in_id,
            'transfer_out_id' => $this->transfer_out_id,
            'receipt_date' => $this->receipt_date,
            'transfer_date' => $this->transfer_date,
            'store_source_loc_id' => new StoreLocationResource($this->sourceLocation),
            'store_dest_loc_id' => new StoreLocationResource($this->destinationLocation),
            'receiver_user_id' => new UserResource($this->receiverUser),
            'notes' => $this->notes,
            'created_by_id' => new UserResource($this->createdBy),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'approved_scm_by_id' => new UserResource($this->approvedSCMBy),
            'approved_scm_at' => $this->approved_scm_at,
            'rejected_by_id' => new UserResource($this->rejectedBy),
            'rejected_at' => $this->rejected_at,
            'rejected_reason' => $this->rejected_reason,
            'isTransfer' => $this->isTransfer,
            'transfer_in_detail' => TransferInDetailResource::collection($this->transferInDetail),
            'attachment' => TIAttachTransResource::collection($this->transferInAttachTrans)
        ];
    }
}
