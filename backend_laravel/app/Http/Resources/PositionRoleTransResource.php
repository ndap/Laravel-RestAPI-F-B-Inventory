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
            'pr_trans_id' => $this->pr_trans_id,
            'position_id' => $this->position_id,
            'role' => new RoleResource($this->role),
            'is_allowed' => $this->is_allowed,
        ];
    }
}
