<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Area;

class StoreLocation extends Model
{
    protected $fillable = [
        'area_id',
        'store_name',
        'store_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'store_location_id', 'store_location_id');
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id', 'area_id');
    }
}
