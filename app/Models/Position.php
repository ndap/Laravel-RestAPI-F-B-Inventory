<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Position extends Model
{
    public $timestamps = false;

    protected $table = 'positions';
    protected $primaryKey = 'position_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'position_id',
        'position_name',
        'isActive',
        'created_by_user',
        'created_at',
        'updated_by_user',
        'updated_at'
    ];

    protected $casts = [
        'isActive' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function positionRoleTrans(): HasMany
    {
        return $this->hasMany(positionRoleTrans::class, 'position_id', 'position_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'position_id', 'position_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user', 'employee_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_user', 'employee_id');
    }

    public function actions(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'position_role_trans', 'position_id', 'role_id')
            ->withPivot('is_allowed')
            ->withTimestamps();
    }

    public function allowedActions(): BelongsToMany
    {
        return $this->actions()->wherePivot('is_allowed', true);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'PST-';

            $latestPosition = static::where('position_id', 'like', $prefix . '%')
                ->orderBy('position_id', 'desc')
                ->first();

            if ($latestPosition) {
                $lastNumber = (int) substr($latestPosition->position_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->position_id = $prefix . sprintf('%03d', $nextNumber);
            $model->created_at = now();
            $model->updated_at = null;
        });
    }
}
