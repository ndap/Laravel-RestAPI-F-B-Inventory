<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\StoreLocation;

class Area extends Model
{

    protected $table = 'area';
    protected $fillable = [
        'area_id',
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
    public static function generateAreaId()
    {
        $last = self::orderBy('area_id', 'desc')->first();
        if ($last && preg_match('/AREA-(\d+)/', $last->area_id, $matches)) {
            $number = intval($matches[1]) + 1;
        } else {
            $number = 1;
        }
        return 'AREA-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
