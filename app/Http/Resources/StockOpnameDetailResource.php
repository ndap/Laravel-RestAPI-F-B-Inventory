<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockOpnameDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stock_opname_detail_id' => $this->stock_opname_detail_id,
            'stock_opname_id' => $this->stock_opname_id,
            'item' => new ItemResource($this->item),
            'quantity' => $this->quantity
        ];
    }
}
