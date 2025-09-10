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
            'id' => $this->material_request_sum_id,
            'material_request_sum_id' => $this->material_request_sum_id,
            'docNum' => $this->material_request_sum_id,
            'status' => $this->status,
            'date' => $this->created_at,
            'createdBy' => new UserResource($this->createdBy),
            'totalRequests' => $this->materialRequestSumTrans->count(),
            'approvedBy' => $this->approvedProcBy ? new UserResource($this->approvedProcBy) : null,
            'approvedAt' => $this->approved_proc_at,
            'rejectedBy' => $this->rejectedProcBy ? new UserResource($this->rejectedProcBy) : null,
            'rejectedAt' => $this->rejected_proc_at,
            'rejectedRemarks' => $this->rejected_remarks,
            'materialRequests' => MRSumTransResource::collection($this->materialRequestSumTrans),
            'material_request_sum_trans' => MRSumTransResource::collection($this->materialRequestSumTrans),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
