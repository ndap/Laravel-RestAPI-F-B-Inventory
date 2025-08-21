<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\AttachmentResource;

class TOAttachTransResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'to_attach_trans_id' => $this->to_attach_trans_id,
            'transfer_out_id' => $this->transfer_out_id,
            'attachment_id' => $this->attachment_id,

            // Relationships
            'attachment' => new AttachmentResource($this->whenLoaded('attachment')),
        ];
    }
}
