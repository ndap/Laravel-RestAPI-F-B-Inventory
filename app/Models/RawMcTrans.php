<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class RawMcTrans extends Model
{
    protected $primaryKey = 'raw_mc_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';
    
    public $timestamps = false;

    protected $fillable = [
        'raw_mc_trans_id',
        'material_calculate_id',
        'raw_material_id',
        'quantity',
        'uom_id',
    ];

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    public function MaterialCalculate(): BelongsTo
    {
        return $this->BelongsTo(MaterialCalculate::class, 'material_calculate_id', 'material_calculate_id');
    }
    public function RawMaterial(): BelongsTo
    {
        return $this->BelongsTo(RawMaterial::class, 'raw_material_id', 'raw_material_id');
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
