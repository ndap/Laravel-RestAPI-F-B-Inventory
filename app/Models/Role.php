<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Role extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'role_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;


    protected $fillable = [
        'role_id',
        'role_name'
    ];

    public function positionRoleTrans(): HasMany
    {
        return $this->hasMany(PositionRoleTrans::class, 'role_id', 'role_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'ROLE-';
            $date = now()->format('Ymd');

            $latestRole = static::where('role_id', 'like', $prefix . '%')
                ->orderBy('role_id', 'desc')
                ->first();

            if ($latestRole) {
                $lastNumber = (int) substr($latestRole->role_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->role_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
