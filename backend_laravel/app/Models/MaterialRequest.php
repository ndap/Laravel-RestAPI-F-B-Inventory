<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialRequest extends Model
{
    protected $primaryKey = 'material_request_id';
    public $incrementing = false;
    protected $keyType = 'string';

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

    public function materialRequestDetail(): HasMany
    {
        return $this->hasMany(MaterialRequestDetail::class, 'material_request_id', 'material_request_id');
    }

    public function materialRequestSumTrans(): HasOne
    {
        return $this->hasOne(MRSumTrans::class, 'material_request_id', 'material_request_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    public function approvedAreaManagerBy()

    {
        return $this->belongsTo(User::class, 'approved_am_by_id', 'employee_id');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MTR-';

            $latestMaterial = static::where('material_request_id', 'like', $prefix . '%')
                ->orderBy('material_request_id', 'desc')
                ->first();

            if ($latestMaterial) {
                $lastNumber = (int) substr($latestMaterial->material_request_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->material_request_id = $prefix . sprintf('%03d', $nextNumber);
            $model->created_at = now();
            $model->updated_at = null;
        });
    }
}
