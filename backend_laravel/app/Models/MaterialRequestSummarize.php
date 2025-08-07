<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialRequestSummarize extends Model
{
    protected $primaryKey = 'material_request_sum_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'material_request_sum_id',
        'status',
        'approved_proc_by_id',
        'approved_proc_at',
        'rejected_proc_by_id',
        'rejected_proc_at',
        'rejected_remarks',
        'created_by_id',
        'created_at',
        'updated_at'
    ];

    public function materialRequestSummarize(): HasOne
    {
        return $this->hasOne(MaterialRequestSummarize::class, 'material_request_sum_id', 'material_request_sum_id');
    }

    public function approvedProcBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_proc_by_id', 'employee_id');
    }

    public function rejectedProcBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_proc_by_id', 'employee_id');
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }
}
