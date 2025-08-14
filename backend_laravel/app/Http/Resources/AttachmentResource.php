<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'attachment_id' => $this->attachment_id,
            'attachment_name' => $this->attachment_name,
            'attachment_url' => $this->attachment_url,
        ];
    }
}