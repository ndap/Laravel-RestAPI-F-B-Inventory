<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemUoMTypeTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'iut_trans_id' => $this->iut_trans_id,
            'uom_id' => $this->uom_id,
            'item_id' => $this->item_id,
            'transaction_type_id' => $this->transaction_type_id,
            'isActive' => $this->isActive,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'uom' => new UomResource($this->uom),
            'transaction_type' => new TransactionTypeResource($this->transactionType),
        ];
    }
}