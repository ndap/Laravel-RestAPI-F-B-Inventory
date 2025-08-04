<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Area;

class StoreLocation extends Model
{

    protected $table = 'store_location';
    protected $fillable = [
        'store_location_id',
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

    public static function generateStoreLocationId()
    {
        $last = self::orderBy('store_location_id', 'desc')->first();
        if ($last && preg_match('/STL-(\d+)/', $last->store_location_id, $matches)) {
            $number = intval($matches[1]) + 1;
        } else {
            $number = 1;
        }
        return 'STL-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
