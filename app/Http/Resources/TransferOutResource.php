<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\TransferOutDetailResource;
use App\Http\Resources\TOAttachTransResource;
use App\Http\Resources\StoreLocationResource;
use App\Http\Resources\userResource;

class TransferOutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transfer_out_id' => $this->transfer_out_id,
            'transfer_date' => $this->transfer_date,
            'store_source_loc_id' => $this->store_source_loc_id,
            'store_dest_loc_id' => $this->store_dest_loc_id,
            'notes' => $this->notes,
            'created_by_id' => $this->created_by_id,
            'created_at' => $this->created_at,
            'approved_am_by_id' => $this->approved_am_by_id,
            'approved_am_at' => $this->approved_am_at,
            'rejected_by_id' => $this->rejected_by_id,
            'rejected_at' => $this->rejected_at,
            'updated_at' => $this->updated_at,
            'isTransfer_in' => $this->isTransfer_in,

            // Relationships
            'source_location' => new StoreLocationResource($this->whenLoaded('sourceLocation')),
            'destination_location' => new StoreLocationResource($this->whenLoaded('destinationLocation')),
            'created_by' => new userResource($this->whenLoaded('createdBy')),
            'approved_area_manager_by' => new userResource($this->whenLoaded('approvedAreaManagerBy')),
            'rejected_by' => new userResource($this->whenLoaded('rejectedBy')),
            'transfer_out_details' => TransferOutDetailResource::collection($this->whenLoaded('transferOutDetail')),
            'attachments' => TOAttachTransResource::collection($this->whenLoaded('transferOutAttachTrans')),
        ];
    }
}
