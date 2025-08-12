<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Area;
use App\Models\StoreLocation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $primaryKey = 'employee_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'employee_id',
        'email',
        'password',
        'phone',
        'photo_profile',
        'created_at',
        'approved_id',
        'approved_at',
        'updated_at',
        'position_id',
        'store_location_id',
        'area_id',
        'isActive',
    ];

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id', 'area_id');
    }

    public function storeLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_location_id', 'store_location_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id', 'position_id');
    }

    public function userApprover()
    {
        return $this->belongsTo(User::class, 'approved_id', 'employee_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = now();
            $model->updated_at = null;
        });
    }

    public function positionRoles()
    {
        // Ambil semua role dari position_role_trans berdasarkan position_id user
        return $this->position
            ? $this->position->positionRoleTrans->map(function($trans) {
                return $trans->role;
            })
            : collect();
    }
    public function canAction($actionName)
    {
        foreach ($this->positionRoles() as $role) {
            if ($role && $role->actions()->where('action_name', $actionName)->wherePivot('is_allowed', true)->exists()) {
                return true;
            }
        }
        return false;
    }
}
