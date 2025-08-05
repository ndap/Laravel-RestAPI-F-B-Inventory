<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'role_id' => $this->role_id ?? $this->id,
            'role_name' => $this->role_name,
            'isActive' => $this->isActive,
            'created_by_user' => $this->created_by_user,
            'created_at' => $this->created_at,
            'updated_by_user' => $this->updated_by_user,
            'updated_at' => $this->updated_at,
        ];
    }
}
