<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Area;
use App\Models\TransferOut;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StoreLocation extends Model
{
    protected $table = 'store_location';
    protected $primaryKey = 'store_location_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'store_location_id',
        'area_id',
        'store_name',
        'store_address',
        'isActive'
    ];

    public function directPurchase(): HasOne
    {
        return $this->hasOne(DirectPurchase::class, 'store_id', 'store_location_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'store_location_id', 'store_location_id');
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id', 'area_id');
    }

    public function stockOpname()
    {
        return $this->hasOne(StockOpname::class, 'store_location_by_id', 'store_location_id');
    }

    public function transferOutAsSource()
    {
        return $this->hasMany(TransferOut::class, 'store_source_loc_id', 'store_location_id');
    }

    public function transferOutAsDestination()
    {
        return $this->hasMany(TransferOut::class, 'store_dest_loc_id', 'store_location_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'STL-';
            $date = now()->format('Ymd');

            $latestLocation = static::where('store_location_id', 'like', $prefix . '%')
                ->orderBy('store_location_id', 'desc')
                ->first();

            if ($latestLocation) {
                $lastNumber = (int) substr($latestLocation->store_location_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->store_location_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
