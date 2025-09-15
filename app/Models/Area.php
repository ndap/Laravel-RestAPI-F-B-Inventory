<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\StoreLocation;

class Area extends Model
{

    protected $table = 'area';
    protected $primaryKey = 'area_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'area_id',
        'area_name',
        'isActive'
    ];

    public function users()
    {
        return $this->hasOne(User::class, 'area_id', 'area_id');
    }

    public function storeLocation()
    {
        return $this->hasMany(StoreLocation::class, 'area_id', 'area_id');
    }
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'AREA-';
            $date = now()->format('Ymd');

            $latestArea = static::where('area_id', 'like', $prefix . '%')
                ->orderBy('area_id', 'desc')
                ->first();

            if ($latestArea) {
                $lastNumber = (int) substr($latestArea->area_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->area_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
