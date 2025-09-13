<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RawMcTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'raw_mc_trans_id' => $this->raw_mc_trans_id,
            'material_product_id' => $this->material_product_id,
            'raw_material_items' => new RawMaterialItemResource($this->RawMaterialItem)
        ];
    }
}
