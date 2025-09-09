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
            
            // Nested relationships
            'uom' => $this->whenLoaded('uom', function () {
                return [
                    'uom_id' => $this->uom->uom_id,
                    'uom_name' => $this->uom->uom_name,
                    'isActive' => $this->uom->isActive,
                ];
            }),
            
            'item' => $this->whenLoaded('item', function () {
                return [
                    'item_id' => $this->item->item_id,
                    'item_name' => $this->item->item_name,
                    'isActive' => $this->item->isActive,
                ];
            }),
            
            'transaction_type' => $this->whenLoaded('transactionType', function () {
                return [
                    'transaction_type_id' => $this->transactionType->transaction_type_id,
                    'transaction_type_name' => $this->transactionType->type_name,
                    'isActive' => $this->transactionType->isActive,
                ];
            }),
        ];
    }
}