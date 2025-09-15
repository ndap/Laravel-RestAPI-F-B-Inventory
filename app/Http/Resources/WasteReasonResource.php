<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WasteReasonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'waste_reason_id' => $this->waste_reason_id,
            'waste_name' => $this->waste_name,
            'isActive' => $this->isActive,
            'created_by' => $this->createdBy ? $this->createdBy->full_name : null,
            'updated_by' => $this->updatedBy ? $this->updatedBy->full_name : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
