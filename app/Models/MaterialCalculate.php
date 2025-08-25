<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class MaterialCalculate extends Model
{
    protected $primaryKey = 'material_calculate_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'material_calculate_id',
        'material_name',
        'uom_id',
    ];

    public function RawMcTrans(): HasOne
    {
        return $this->hasOne(RawMcTrans::class, 'material_calculate_id', 'material_calculate_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MC-';
            $date = now()->format('Ymd');

            $latestMaterialCalculate = static::where('material_calculate_id', 'like', $prefix . '%')
                ->orderBy('material_calculate_id', 'desc')
                ->first();

            if ($latestMaterialCalculate) {
                $lastNumber = (int) substr($latestMaterialCalculate->material_calculate_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->material_calculate_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
