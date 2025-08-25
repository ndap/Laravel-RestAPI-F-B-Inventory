<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferInDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transfer_in_detail_id' => $this->transfer_in_detail_id,
            'transfer_in_id' => $this->transfer_in_id,
            'item' => new ItemResource($this->item),
            'transfer_qty' => $this->transfer_qty,
            'received_qty' => $this->received_qty
        ];
    }
}
