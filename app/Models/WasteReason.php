<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class WasteReason extends Model
{
    protected $primaryKey = 'waste_reason_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'waste_reason_id',
        'waste_name',
        'created_by_id',
        'created_at',
        'updated_by_id',
        'updated_at',
        'isActive',
        
    ];

    // Relasi ke User (creator)
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    // Relasi ke User (updater)
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'WR-';
            $date = now()->format('Ymd');

            $latestWasteReason = static::where('waste_reason_id', 'like', $prefix . '%')
                ->orderBy('waste_reason_id', 'desc')
                ->first();

            if ($latestWasteReason) {
                $lastNumber = (int) substr($latestWasteReason->waste_reason_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->waste_reason_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
