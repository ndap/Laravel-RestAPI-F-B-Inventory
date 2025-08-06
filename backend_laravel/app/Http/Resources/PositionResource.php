<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PositionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'position_id' => $this->position_id,
            'position_name' => $this->position_name,
            'isActive' => $this->isActive,
            'created_by_user' => new UserResource($this->createdBy),
            'created_at' => $this->created_at,
            'updated_by_user' => new UserResource($this->updatedBy),
            'updated_at' => $this->updated_at,
            'position_role_trans' => PositionRoleTransResource::collection($this->positionRoleTrans),
        ];
    }
}
