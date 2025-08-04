<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Role extends Model
{
    protected $fillable = [
        'role_name'
    ];

    public function positionRoleTrans(): HasOne
    {
        return $this->hasOne(PositionRoleTrans::class, 'role_id', 'role_id');
    }
}
