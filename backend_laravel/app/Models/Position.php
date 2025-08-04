<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Position extends Model
{

    protected $table = 'positions';
    protected $fillable = [
        'position_id',
        'position_name',
        'isActive',
        'created_by_user',
        'created_at',
        'updated_by_user',
        'updated_at'
    ];

    public function positionRoleTrans(): HasOne
    {
        return $this->hasOne(positionRoleTrans::class, 'position_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'position_id', 'position_id');
    }

    public static function generatePositionId()
    {
        $last = self::orderBy('position_id', 'desc')->first();
        if ($last && preg_match('/POS-(\d+)/', $last->position_id, $matches)) {
            $number = intval($matches[1]) + 1;
        } else {
            $number = 1;
        }
        return 'POS-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
