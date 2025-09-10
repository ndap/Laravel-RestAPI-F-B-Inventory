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
            'fullName' => $this->full_name,
            'full_name' => $this->full_name,
            'employeeId' => $this->employee_id,
            'employee_id' => $this->employee_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'photoProfile' => $this->photo_profile,
            'photo_profile' => $this->photo_profile,
            'createdAt' => $this->created_at,
            'created_at' => $this->created_at,
            'approvedId' => $this->approved_id,
            'approved_id' => $this->approved_id,
            'approvedAt' => $this->approved_at,
            'approved_at' => $this->approved_at,
            'updatedAt' => $this->updated_at,
            'updated_at' => $this->updated_at,
            'position' => new PositionResource($this->position),
            'storeLocation' => new StoreLocationResource($this->storeLocation),
            'store_location' => new StoreLocationResource($this->storeLocation),
            'area' => new AreaResource($this->area),
            'isActive' => $this->isActive,
        ];
    }
}
