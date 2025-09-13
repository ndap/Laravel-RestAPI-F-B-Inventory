<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UoM extends Model
{

    protected $table = 'uom_s';

    protected $primaryKey = 'uom_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uom_id',
        'uom_name',
        'isActive',
        'created_at',
        'updated_at',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasMany(ItemUoMTypeTrans::class, 'uom_id', 'uom_id');
    }

    public function rawMaterialItem()
    {
        return $this->hasOne(RawMaterialItem::class, 'uom_id', 'uom_id');
    }

    public function materialProduct()
    {
        return $this->hasOne(MaterialProduct::class, 'uom_id', 'uom_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'UOM-';
            $date = now()->format('Ymd');

            $latestUom = static::where('uom_id', 'like', $prefix . '%')
                ->orderBy('uom_id', 'desc')
                ->first();

            if ($latestUom) {
                $lastNumber = (int) substr($latestUom->uom_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->uom_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
