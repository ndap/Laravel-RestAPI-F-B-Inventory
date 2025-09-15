<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $primaryKey = 'task_id';
    protected $fillable = [
        'task_type',
        'related_id',
        'priority',
        'title',
        'description',
        'assigned_to',
        'is_done',
        'due_date',
        'area_id',         // tambahkan ini
        'approval_step'    // tambahkan ini
    ];

    protected $casts = [
        'assigned_to' => 'array',
        'is_done' => 'boolean',
        'due_date' => 'datetime',
    ];
}