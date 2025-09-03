<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'task_id' => $this->task_id,
            'task_type' => $this->task_type,
            'related_id' => $this->related_id,
            'priority' => $this->priority,
            'title' => $this->title,
            'description' => $this->description,
            'assigned_to' => $this->assigned_to,
            'is_done' => $this->is_done,
            'due_date' => $this->due_date,
            'created_at' => $this->created_at,
        ];
    }
}