<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RawMaterialResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'raw_material_id' => $this->raw_material_id,
            'raw_material_name' => $this->raw_material_name,
            'item_id' => $this->item_id,
            'item' => $this->item, // relasi ke Item
        ];
    }
}
