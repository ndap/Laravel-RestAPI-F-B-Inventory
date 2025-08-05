<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PositionRoleTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'position_id' => $this->position_id,
            'role_id' => $this->role_id,
            'role' => new RoleResource($this->whenLoaded('role')),
            'created_by_user' => $this->created_by_user,
            'created_at' => $this->created_at,
            'updated_by_user' => $this->updated_by_user,
            'updated_at' => $this->updated_at,
        ];
    }
}
