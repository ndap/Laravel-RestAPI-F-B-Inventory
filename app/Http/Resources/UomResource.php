<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UomResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "uom_id" => $this->uom_id,
            "uom_name" => $this->uom_name,
            "isActive" => $this->isActive,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
        ];
    }
}
