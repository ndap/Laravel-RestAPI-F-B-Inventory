<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GRPOAttachmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'attachment_id' => $this->attachment_id,
            'attachment' => $this->attachment,
        ];
    }
}
