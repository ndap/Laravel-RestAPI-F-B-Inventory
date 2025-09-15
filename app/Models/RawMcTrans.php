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
        'material_product_id',
        'raw_material_item_id',
    ];

    public function MaterialProduct(): BelongsTo
    {
        return $this->BelongsTo(MaterialProduct::class, 'material_product_id', 'material_product_id');
    }
    public function RawMaterialItem(): BelongsTo
    {
        return $this->BelongsTo(RawMaterialItem::class, 'raw_material_item_id', 'raw_material_item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'RM-TRANS-';
            $date = now()->format('Ymd');

            $latestRawMaterial = static::where('raw_mc_trans_id', 'like', $prefix . '%')
                ->orderBy('raw_mc_trans_id', 'desc')
                ->first();

            if ($latestRawMaterial) {
                $lastNumber = (int) substr($latestRawMaterial->raw_mc_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->raw_mc_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
