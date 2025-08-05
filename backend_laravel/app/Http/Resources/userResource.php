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
            'created_at' => $this->created_at = now(),
            'approved_id' => $this->approved_id,
            'approved_at' => $this->approved_at,
            'updated_at' => $this->created_at = null,
            'position' => new PositionResource($this->position),
            'store_location' => new StoreLocationResource($this->storeLocation),
            'area_id' => $this->area_id,
            'isActive' => $this->isActive,
        ];
    }
}
