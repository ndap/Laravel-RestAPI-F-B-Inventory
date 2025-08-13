<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleAction extends Model
{
    protected $fillable = ['action_name'];

    public $timestamps = false;

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'role_role_action',
            'role_action_id',  // foreign key di tabel pivot ke tabel role_actions
            'role_id'          // foreign key di tabel pivot ke tabel roles
        )->withPivot('is_allowed');
    }
}

