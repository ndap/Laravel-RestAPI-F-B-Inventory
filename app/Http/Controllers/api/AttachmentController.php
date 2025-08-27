<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use Illuminate\Http\Request;

class AttachmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Attachment::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('attachment_id', 'like', '%' . $search . '%')
                    ->orWhere('attachment_name', 'like', '%' . $search . '%')
                    ->orWhere('attachment_path', 'like', '%' . $search . '%');
            });
        }

        // Filter by file type
        if ($request->has('file_type') && $request->file_type) {
            $query->where('attachment_name', 'like', '%.' . $request->file_type . '%');
        }

        // Filter by created date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $attachments = $query->paginate($perPage);

        return response()->json([
            'data' => AttachmentResource::collection($attachments),
            'pagination' => [
                'current_page' => $attachments->currentPage(),
                'last_page' => $attachments->lastPage(),
                'per_page' => $attachments->perPage(),
                'total' => $attachments->total(),
            ]
        ]);
    }

    public function show($attachment_id)
    {
        $attachment = Attachment::findOrFail($attachment_id);
        return new AttachmentResource($attachment);
    }
}
