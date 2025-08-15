<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;

class AttachmentController extends Controller
{
    public function index()
    {
        return AttachmentResource::collection(Attachment::all());
    }

    public function show($attachment_id)
    {
        $attachment = Attachment::findOrFail($attachment_id);
        return new AttachmentResource($attachment);
    }
}
