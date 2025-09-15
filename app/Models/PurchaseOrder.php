<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $primaryKey = 'purchase_order_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'purchase_order_id',
        'purchase_date',
        'vendor_code',
        'vendor_name',
        'status'
    ];

    public function purchaseOrderDetail()
    {
        return $this->hasMany(PurchaseOrderDetail::class, 'purchase_order_id', 'purchase_order_id');
    }

    public function GRPOs()
    {
        return $this->hasOne(GRPO::class, 'purchase_order_id', 'purchase_order_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'PO-';

            $latestPurchaseOrder = static::where('purchase_order_id', 'like', $prefix . '%')
                ->orderBy('purchase_order_id', 'desc')
                ->first();

            if ($latestPurchaseOrder) {
                $lastNumber = (int) substr($latestPurchaseOrder->purchase_order_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->purchase_order_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
