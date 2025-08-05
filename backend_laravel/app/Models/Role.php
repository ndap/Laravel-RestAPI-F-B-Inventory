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
    protected $fillable = [
        'role_id',
        'role_name'
    ];

    public function positionRoleTrans(): HasMany
    {
        return $this->hasMany(PositionRoleTrans::class, 'role_id', 'role_id');
    }

    public static function generateRoleId()
    {
        $last = self::orderBy('role_id', 'desc')->first();
        if ($last && preg_match('/ROL-(\d+)/', $last->role_id, $matches)) {
            $number = intval($matches[1]) + 1;
        } else {
            $number = 1;
        }
        return 'ROL-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
