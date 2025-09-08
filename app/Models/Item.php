<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    protected $primaryKey = 'item_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'item_id',
        'item_name',
        'uom_id',
        'isActive',
        'created_at',
        'updated_at',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasOne(ItemUoMTypeTrans::class, 'item_id', 'item_id');
    }

    // Alias agar kompatibel dengan pemanggilan di controller: 'uomTypeTrans'
    public function uomTypeTrans()
    {
        return $this->hasOne(ItemUoMTypeTrans::class, 'item_id', 'item_id');
    }

    // Relasi ke UoM sesuai kebutuhan controller
    public function uom()
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    public function materialRequestDetail(): HasOne
    {
        return $this->hasOne(MaterialRequestDetail::class, 'item_id', 'item_id');
    }

    public function stockOpnameDetail()
    {
        return $this->hasOne(StockOpnameDetail::class, 'item_id', 'item_id');
    }

    public function transferOutDetail()
    {
        return $this->hasOne(TransferOutDetail::class, 'item_id', 'item_id');
    }

    public function transferInDetail()
    {
        return $this->hasOne(TransferInDetail::class, 'item_id', 'item_id');
    }

    public function wasteDetail()
    {
        return $this->hasOne(WasteDetail::class, 'item_id', 'item_id');
    }

    public function purchaseOrderDetail()
    {
        return $this->hasOne(PurchaseOrderDetail::class, 'item_id', 'item_id');
    }

    public function GRPODetail()
    {
        return $this->hasOne(GRPODetail::class, 'item_id', 'item_id');
    }

    public function rawMaterial()
    {
        return $this->hasOne(RawMaterial::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'ITEM-';
            $date = now()->format('Ymd');

            $latestItem = static::where('item_id', 'like', $prefix . '%')
                ->orderBy('item_id', 'desc')
                ->first();

            if ($latestItem) {
                $lastNumber = (int) substr($latestItem->item_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->item_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
