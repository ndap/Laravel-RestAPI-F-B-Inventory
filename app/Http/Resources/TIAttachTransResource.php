<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TIAttachTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ti_attach_trans_id' => $this->ti_attach_trans_id,
            'transfer_in_id' => $this->transfer_in_id,
            'attachments' => new AttachmentResource($this->attachment)
        ];
    }
}
