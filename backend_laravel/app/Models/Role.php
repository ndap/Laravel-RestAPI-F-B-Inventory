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

    public function actions()
    {
        return $this->belongsToMany(
            RoleAction::class,
            'role_role_action',
            'role_id',         // foreign key di tabel pivot ke tabel roles
            'role_action_id'   // foreign key di tabel pivot ke tabel role_actions
        )->withPivot('is_allowed');
    }

    public function can($actionName)
    {
        return $this->actions()
            ->where('action_name', $actionName)
            ->wherePivot('is_allowed', true)
            ->exists();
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
                $lastNumber = (int) substr($latestRole->role_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->role_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
