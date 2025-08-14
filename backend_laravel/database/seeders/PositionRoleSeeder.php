<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Position;
use App\Models\Role;
use App\Models\PositionRoleTrans;

class PositionRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get positions
        $areaManagerPosition = Position::where('position_name', 'Area Manager')->first();
        $userOutletPosition = Position::where('position_name', 'User Outlet')->first();
        $itHeadOfficePosition = Position::where('position_name', 'IT Head Office')->first();

        // Get roles
        $administratorRole = Role::where('role_name', 'Administrator')->first();
        $userOutletRole = Role::where('role_name', 'User Outlet')->first();
        $superAdminRole = Role::where('role_name', 'Super Admin')->first();
        $manageOutletPositionRole = Role::where('role_name', 'manage_outlet_position_access')->first();

        // Area Manager gets Administrator role (which has approve_proposal permission)
        if ($areaManagerPosition && $administratorRole) {
            PositionRoleTrans::create([
                'position_id' => $areaManagerPosition->position_id,
                'role_id' => $administratorRole->role_id
            ]);
        }

        // User Outlet position gets User Outlet role
        if ($userOutletPosition && $userOutletRole) {
            PositionRoleTrans::create([
                'position_id' => $userOutletPosition->position_id,
                'role_id' => $userOutletRole->role_id
            ]);
        }

        // IT Head Office gets Super Admin role
        if ($itHeadOfficePosition && $superAdminRole) {
            PositionRoleTrans::create([
                'position_id' => $itHeadOfficePosition->position_id,
                'role_id' => $superAdminRole->role_id
            ]);
        }
    }
}
