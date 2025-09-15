<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderDetail extends Model
{
    protected $primaryKey = 'purchase_order_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'purchase_order_detail_id',
        'purchase_order_id',
        'item_id',
        'quantity',
        'remaining_qty',
        'UoM'
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'purchase_order_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'POD-';

            $latestPurchaseOrder = static::where('purchase_order_detail_id', 'like', $prefix . '%')
                ->orderBy('purchase_order_detail_id', 'desc')
                ->first();

            if ($latestPurchaseOrder) {
                $lastNumber = (int) substr($latestPurchaseOrder->purchase_order_detail_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->purchase_order_detail_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
