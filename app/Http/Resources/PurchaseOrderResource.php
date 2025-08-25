<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'purchase_order_id' => $this->purchase_order_id,
            'purchase_date' => $this->purchase_date,
            'vendor_code' => $this->vendor_code,
            'vendor_name' => $this->vendor_name,
            'status' => $this->status,
            'purchase_order_detail' => PurchaseOrderDetailResource::collection($this->purchaseOrderDetail)
        ];
    }
}
