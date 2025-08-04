<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\StoreLocation;

class Area extends Model
{
    protected $fillable = [
        'area_name',
    ];

    public function users()
    {
        return $this->hasOne(User::class, 'area_id', 'area_id');
    }

    public function storeLocation()
    {
        return $this->hasMany(StoreLocation::class, 'area_id', 'area_id');
    }
}
