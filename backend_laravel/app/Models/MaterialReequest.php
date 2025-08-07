<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialReequest extends Model
{
    protected $fillable = [
        'material_request_id',
        'requested_date',
        'due_date',
        'reason',
        'status',
        'created_by_id',
        'created_at',
        'updated_at',
        'approved_am_by_id',
        'approved_am_at',
        'rejected_by_id',
        'rejected_at',
        'rejected_reason',
        'isSubmission'
    ];
}
