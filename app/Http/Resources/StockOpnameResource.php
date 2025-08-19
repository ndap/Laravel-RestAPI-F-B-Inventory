<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockOpnameResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stock_opname_id' => $this->stock_opname_id,
            'stock_opname_date' => $this->stock_opname_date,
            'input_date' => $this->input_date,
            'store_location_by_id' => new StoreLocationResource($this->storeLocationBy),
            'counted_by_id' => new UserResource($this->countedBy),
            'prepared_by_id' => new UserResource($this->preparedBy),
            'status' => $this->status,
            'created_by_id' => new UserResource($this->createdBy),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'details' => StockOpnameDetailResource::collection($this->stockOpnameDetail)
        ];
    }
}
