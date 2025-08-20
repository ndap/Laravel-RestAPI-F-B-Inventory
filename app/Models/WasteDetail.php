<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WasteDetail extends Model
{
    protected $primaryKey = 'waste_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'waste_detail_id',
        'waste_id',
        'item_id',
        'quantity',
        'waste_reason_id',
    ];

    // Relasi ke Waste (belongs to)
    public function waste(): BelongsTo
    {
        return $this->belongsTo(Waste::class, 'waste_id', 'waste_id');
    }

    // Relasi ke Item (belongs to)
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    // Relasi ke WasteReason (hasOne)
    public function wasteReason(): HasOne
    {
        return $this->hasOne(WasteReason::class, 'waste_reason_id', 'waste_reason_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'WD-';
            $date = now()->format('Ymd');

            $latestWasteDetail = static::where('waste_detail_id', 'like', $prefix . '%')
                ->orderBy('waste_detail_id', 'desc')
                ->first();

            if ($latestWasteDetail) {
                $lastNumber = (int) substr($latestWasteDetail->waste_detail_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->waste_detail_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
