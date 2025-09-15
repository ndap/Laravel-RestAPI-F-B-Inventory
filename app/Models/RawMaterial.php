<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class RawMaterial extends Model
{
    protected $primaryKey = 'raw_material_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'raw_material_id',
        'raw_material_name',
        'item_id',
    ];

    // Relasi ke User (creator)
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    // Relasi ke WasteDetail (hasOne)
    public function RawMaterial(): HasOne
    {
        return $this->hasOne(RawMaterial::class, 'raw_material_id', 'raw_material_id');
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
                $lastNumber = (int) substr($latestWaste->waste_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->waste_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
