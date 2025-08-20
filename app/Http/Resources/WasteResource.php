<?php

namespace App\Http\Resources;

use App\Models\WasteDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WasteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        return [
            'waste_id' => $this->waste_id,
            'waste_date' => $this->waste_date,
            'remarks' => $this->remarks,
            'created_by' => $this->createdBy ? $this->createdBy->full_name : null,
            'approved_am_by' => $this->approved_am_by_id,
            'approved_am_at' => $this->approved_am_at,
            'approved_acc_by' => $this->approved_acc_by_id,
            'approved_acc_at' => $this->approved_acc_at,
            'rejected_by_id' => $this->rejected_by_id,
            'rejected_at' => $this->rejected_at,
            'rejected_reason' => $this->rejected_reason,
            'waste_detail' => new WasteDetailResource($this->WasteDetail),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
