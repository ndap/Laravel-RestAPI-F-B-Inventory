<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WasteDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'waste_detail_id' => $this->waste_detail_id,
            'waste_id' => $this->waste_id,
            'item_id' => new ItemResource($this->item),
            'quantity' => $this->quantity,
            'waste_reason' => new WasteReasonResource($this->wasteReason),
        ];
    }
}
