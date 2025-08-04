<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = ['Super Admin', 'Administrator', 'User Outlet'];
        foreach ($roles as $name) {
            Role::create([
                'role_id' => Role::generateRoleId(),
                'role_name' => $name,
            ]);
        }
    }
}
