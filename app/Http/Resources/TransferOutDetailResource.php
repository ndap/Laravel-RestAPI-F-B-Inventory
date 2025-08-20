<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ItemResource;

class TransferOutDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transfer_out_detail_id' => $this->transfer_out_detail_id,
            'transfer_out_id' => $this->transfer_out_id,
            'item_id' => $this->item_id,
            'transfer_qty' => $this->transfer_qty,

            // Relationships
            'item' => new ItemResource($this->whenLoaded('item')),
        ];
    }
}
