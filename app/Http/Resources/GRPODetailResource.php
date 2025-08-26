<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GRPODetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'grpo_detail_id' => $this->grpo_detail_id,
            'grpo_id' => $this->grpo_id,
            'item_id' => $this->item_id,
            'quantity' => $this->quantity,
            'remaining_qty' => $this->remaining_qty,
            'UoM' => $this->UoM,
            'item' => $this->item,
        ];
    }
}
