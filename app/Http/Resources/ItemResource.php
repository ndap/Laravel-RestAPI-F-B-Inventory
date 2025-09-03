<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "item_id" => $this->item_id,
            "item_name" => $this->item_name,
            "uom_id" => $this->uom_id,
            "isActive" => $this->isActive,
            "uom" => new UomResource($this->whenLoaded('uom')),
            "uom_type_trans" => new ItemUomTypeTransResource($this->itemUoMTypeTrans),
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
        ];
    }
}
