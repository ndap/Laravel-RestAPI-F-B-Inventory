<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class RawMaterialItem extends Model
{
    protected $table = 'raw_material_items';
    protected $primaryKey = 'raw_material_item_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'raw_material_item_id',
        'item_id',
        'quantity',
        'uom_id'
    ];

    public function rawMcTrans()
    {
        return $this->hasOne(RawMcTrans::class, 'raw_material_item_id', 'raw_material_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    public function uom()
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'RMI-';
            $date = now()->format('Ymd');

            $latestRawMaterialItem = static::where('raw_material_item_id', 'like', $prefix . '%')
                ->orderBy('raw_material_item_id', 'desc')
                ->first();

            if ($latestRawMaterialItem) {
                $lastNumber = (int) substr($latestRawMaterialItem->raw_material_item_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->raw_material_item_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
