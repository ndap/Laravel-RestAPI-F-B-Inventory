<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RawMaterialItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'raw_material_item_id' => $this->raw_material_item_id,
            'items' => new ItemResource($this->item),
            'quantity' => $this->quantity,
            'uoms' => new UomResource($this->uom)
        ];
    }
}
