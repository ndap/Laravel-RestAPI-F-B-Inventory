<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GRPOResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'grpo_id' => $this->grpo_id,
            'purchase_order_id' => $this->purchase_order_id,
            'receive_date' => $this->receive_date,
            'expense_type_id' => $this->expense_type_id,
            'shipper_user_id' => $this->shipper_user_id,
            'receiver_user_id' => $this->receiver_user_id,
            'vendor_code' => $this->vendor_code,
            'vendor_name' => $this->vendor_name,
            'notes' => $this->notes,
            'status' => $this->status,
            'created_by_id' => $this->created_by_id,
            'approved_sc_by_id' => $this->approved_sc_by_id,
            'approved_sc_at' => $this->approved_sc_at,
            'rejected_sc_by_id' => $this->rejected_sc_by_id,
            'rejected_sc_at' => $this->rejected_sc_at,
            'rejected_reason' => $this->rejected_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relations
            'purchase_order' => $this->purchaseOrder,
            'details' => GRPODetailResource::collection($this->GRPODetail),
            'attachments' => GRPOAttachmentResource::collection($this->GRPOAttachTrans),
        ];
    }
}
