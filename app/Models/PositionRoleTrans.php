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

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'PRT-';
            $date = now()->format('Ymd');

            $latestPRT = static::where('pr_trans_id', 'like', $prefix . '%')
                ->orderBy('pr_trans_id', 'desc')
                ->first();

            if ($latestPRT) {
                $lastNumber = (int) substr($latestPRT->pr_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->pr_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
