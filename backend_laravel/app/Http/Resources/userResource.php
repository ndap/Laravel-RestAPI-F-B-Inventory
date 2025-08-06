<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'full_name' => $this->full_name,
            'employee_id' => $this->employee_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'photo_profile' => $this->photo_profile,
            'created_at' => $this->created_at,
            'approved_id' => $this->approved_id,
            'approved_at' => $this->approved_at,
            'updated_at' => $this->updated_at,
            'position' => $this->position ? new PositionResource($this->position) : null,
            'store_location' => $this->storeLocation ? new StoreLocationResource($this->storeLocation) : null,
            'area' => $this->area ? new AreaResource($this->area) : null,
            'isActive' => $this->isActive,
        ];
    }
}
