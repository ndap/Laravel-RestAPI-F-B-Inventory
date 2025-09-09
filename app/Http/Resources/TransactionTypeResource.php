<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "transaction_type_id" => $this->transaction_type_id,
            "transaction_type_name" => $this->type_name,
            "type_name" => $this->type_name,
            "isActive" => $this->isActive,
        ];
    }
}
