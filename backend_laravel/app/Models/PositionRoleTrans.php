<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PositionRoleTrans extends Model
{
    protected $primaryKey = 'pr_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'pr_trans_id',
        'position_id',
        'role_id'
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id', 'position_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }
}
