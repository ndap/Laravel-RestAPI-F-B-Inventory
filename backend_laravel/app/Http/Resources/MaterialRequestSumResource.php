<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialRequestSumResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'material_request_sum_id' => $this->material_request_sum_id,
            'status' => $this->status,
            'approved_proc_by_id' => new UserResource($this->approvedProcBy),
            'approved_proc_at' => $this->approved_proc_at,
            'rejected_proc_by_id' => new UserResource($this->rejectedProcBy),
            'rejected_proc_at' => $this->rejected_proc_at,
            'rejected_remarks' => $this->rejected_remarks,
            'created_by_id' => new UserResource($this->createdBy),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'material_request_sum_trans' => MRSumTransResource::collection($this->materialRequestSumTrans)
        ];
    }
}
