<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DirectPurchaseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'direct_purchase_id' => $this->direct_purchase_id,
            'purchase_date' => $this->purchase_date,
            'purchase_store_name' => $this->purchase_store_name,
            'expense' => new ExpenseResource($this->expense),
            'store_location' => new StoreLocationResource($this->storeLocation),
            'created_by' => $this->createdBy ? $this->createdBy->full_name : null,
            'total_dir_purch' => $this->total_dir_purch,
            'notes' => $this->notes,
            'status' => $this->status,
            'isInterface' => $this->isInterface,
            'details' => DirectPurchaseDetailResource::collection($this->directPurchaseDetail),
            'attachments' => $this->dirAttachTrans->map(function ($dirAttach) {
                return new AttachmentResource($dirAttach->attachment);
            }),
            'approved_am_by' => $this->approved_am_by_id,
            'approved_am_at' => $this->approved_am_at,
            'approved_scm_by' => $this->approved_scm_by_id,
            'approved_scm_at' => $this->approved_scm_at,
            'approved_acc_by' => $this->approved_acc_by_id,
            'approved_acc_at' => $this->approved_acc_at,
            'rejected_by_id' => $this->rejected_by_id,
            'rejected_at' => $this->rejected_at,
            'rejected_reason' => $this->rejected_reason,
            'rejected_by_name' => $this->rejectedBy ? $this->rejectedBy->full_name : null
        ];
    }
}
