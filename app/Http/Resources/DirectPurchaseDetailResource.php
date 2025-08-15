<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DirectPurchaseDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'direct_purchase_detail_id' => $this->direct_purchase_detail_id,
            'item' => new ItemResource($this->item),
            'quantity' => $this->quantity,
            'item_price' => $this->item_price,
            'item_total_price' => $this->item_total_price,
        ];
    }
}
