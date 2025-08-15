<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $primaryKey = 'stock_opname_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'stock_opname_id',
        'stock_opname_date',
        'input_date',
        'store_location_by_id',
        'counted_by_id',
        'prepared_by_id',
        'status',
        'created_by_id',
        'created_at',
        'updated_at',
    ];

    public function stockOpnameDetail()
    {
        return $this->hasMany(StockOpnameDetail::class, 'stock_opname_id', 'stock_opname_id');
    }

    public function storeLocationBy()
    {
        return $this->belongsTo(StoreLocation::class, 'store_location_by_id', 'store_location_id');
    }

    public function countedBy()
    {
        return $this->belongsTo(User::class, 'counted_by_id', 'employee_id');
    }

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by_id', 'employee_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'SO-';
            $date = now()->format('Ymd');

            $latestStockOpname = static::where('stock_opname_id', 'like', $prefix . '%')
                ->orderBy('stock_opname_id', 'desc')
                ->first();

            if ($latestStockOpname) {
                $lastNumber = (int) substr($latestStockOpname->stock_opname_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->stock_opname_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
