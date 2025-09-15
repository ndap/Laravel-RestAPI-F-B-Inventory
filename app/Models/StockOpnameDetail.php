<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameDetail extends Model
{
    protected $primaryKey = 'stock_opname_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'stock_opname_detail_id',
        'stock_opname_id',
        'item_id',
        'quantity'
    ];

    public function stockOpname()
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id', 'stock_opname_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'SOD-';
            $date = now()->format('Ymd');

            $latestStockOpnameDetail = static::where('stock_opname_detail_id', 'like', $prefix . '%')
                ->orderBy('stock_opname_detail_id', 'desc')
                ->first();

            if ($latestStockOpnameDetail) {
                $lastNumber = (int) substr($latestStockOpnameDetail->stock_opname_detail_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->stock_opname_detail_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
