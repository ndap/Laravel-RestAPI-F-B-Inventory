<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function materialRequestSummarizeTrans(): HasMany
    {
        return $this->hasMany(MRSumTrans::class, 'material_request_sum_id', 'material_request_sum_id');
    }

    public function materialRequestSumTrans(): HasMany
    {
        return $this->hasMany(MRSumTrans::class, 'material_request_sum_id', 'material_request_sum_id');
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

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MRS-';
            $date = now()->format('Ymd');

            $latestMaterialRequestSum = static::where('material_request_sum_id', 'like', $prefix . '%')
                ->orderBy('material_request_sum_id', 'desc')
                ->first();

            if ($latestMaterialRequestSum) {
                $lastNumber = (int) substr($latestMaterialRequestSum->material_request_sum_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->material_request_sum_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
