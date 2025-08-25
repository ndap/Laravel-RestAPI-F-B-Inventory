<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'purchase_order_detail_id' => $this->purchase_order_detail_id,
            'purchase_order_id' => $this->purchase_order_id,
            'item' => new ItemResource($this->item),
            'quantity' => $this->quantity,
            'remaining_qty' => $this->remaining_qty,
            'UoM' => $this->UoM
        ];
    }
}
