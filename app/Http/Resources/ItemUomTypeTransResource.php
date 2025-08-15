<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemUomTypeTransResource extends JsonResource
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
            "uom" => new UomResource($this->uom),
            "transaction_type" => new TransactionTypeResource($this->transactionType),
            "isActive" => $this->isActive,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
        ];
    }
}
