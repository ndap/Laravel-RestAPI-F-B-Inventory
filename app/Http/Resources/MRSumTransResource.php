<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MRSumTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'mr_sum_trans_id' => $this->mr_sum_trans_id,
            'material_request_sum_id' => $this->material_request_sum_id,
            'material_request_id' => $this->material_request_id,
            'material_request' => $this->whenLoaded('materialRequest', function () {
                return new MaterialRequestResource($this->materialRequest);
            })
        ];
    }
}
