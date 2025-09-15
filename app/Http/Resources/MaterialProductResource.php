<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'material_product_id' => $this->material_product_id,
            'material_name' => $this->material_name,
            'quantity' => $this->quantity,
            'uoms' => new UomResource($this->uom),
            'raw_mc_trans' => RawMcTransResource::collection($this->RawMcTrans)
        ];
    }
}
