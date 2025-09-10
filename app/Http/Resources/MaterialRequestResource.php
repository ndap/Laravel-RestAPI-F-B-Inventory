<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'material_request_id' => $this->material_request_id,
            'requested_date' => $this->requested_date,
            'requestedDate' => $this->requested_date,
            'due_date' => $this->due_date,
            'reason' => $this->reason,
            'status' => $this->status,
            'details' => MaterialRequestDetailResource::collection($this->materialRequestDetail),
            'createdBy' => new UserResource($this->createdBy),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'approved_AM_by_id' => new UserResource($this->approvedAreaManagerBy),
            'approved_AM_at' => $this->approved_am_at,
            'rejected_by_id' => new UserResource($this->rejectedBy),
            'rejected_at' => $this->rejected_at,
            'rejected_reason' => $this->rejected_reason,
            'isSubmission' => $this->isSubmission ?? false
        ];
    }
}
