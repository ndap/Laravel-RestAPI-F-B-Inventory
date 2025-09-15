<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class MaterialProduct extends Model
{
    protected $table = 'material_products';
    protected $primaryKey = 'material_product_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'material_product_id',
        'material_name',
        'quantity',
        'uom_id',
        'created_by_id',
        'updated_by_id'
    ];

    public function RawMcTrans(): HasMany
    {
        return $this->hasMany(RawMcTrans::class, 'material_product_id', 'material_product_id');
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MP-';
            $date = now()->format('Ymd');

            $latestMaterialProduct = static::where('material_product_id', 'like', $prefix . '%')
                ->orderBy('material_product_id', 'desc')
                ->first();

            if ($latestMaterialProduct) {
                $lastNumber = (int) substr($latestMaterialProduct->material_product_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->material_product_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
