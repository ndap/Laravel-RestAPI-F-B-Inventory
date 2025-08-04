<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Position extends Model
{
    protected $fillable = [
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
}
