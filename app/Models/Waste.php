<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Waste extends Model
{
    protected $primaryKey = 'waste_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'waste_id',
        'waste_date',
        'created_by_id',
        'remarks',
        'approved_am_by_id',
        'approved_am_at',
        'approved_acc_by_id',
        'approved_acc_at',
        'rejected_by_id',
        'rejected_at',
        'rejected_reason',
    ];

    // Relasi ke User (creator)
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    // Relasi ke User (approved AM)
    public function approvedAMBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_am_by_id', 'employee_id');
    }

    // Relasi ke User (approved ACC)
    public function approvedACCBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_acc_by_id', 'employee_id');
    }

    // Relasi ke User (rejected)
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_id', 'employee_id');
    }

    // Relasi ke WasteDetail (hasOne)
    public function wasteDetail(): HasOne
    {
        return $this->hasOne(WasteDetail::class, 'waste_id', 'waste_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'W-';
            $date = now()->format('Ymd');

            $latestWaste = static::where('waste_id', 'like', $prefix . '%')
                ->orderBy('waste_id', 'desc')
                ->first();

            if ($latestWaste) {
                $lastNumber = (int) substr($latestWaste->waste_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->waste_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
