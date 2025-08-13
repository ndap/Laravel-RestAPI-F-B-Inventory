<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\RoleAction;
use Illuminate\Support\Facades\DB;

class RoleRoleActionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get roles
        $superAdminRole = Role::where('role_name', 'Super Admin')->first();
        $administratorRole = Role::where('role_name', 'Administrator')->first();
        $userOutletRole = Role::where('role_name', 'User Outlet')->first();

        // Get role actions
        $approveProposalAction = RoleAction::where('action_name', 'approve_proposal')->first();
        $createProposalAction = RoleAction::where('action_name', 'create_proposal')->first();
        $editProposalAction = RoleAction::where('action_name', 'edit_proposal')->first();
        $deleteProposalAction = RoleAction::where('action_name', 'delete_proposal')->first();
        $viewProposalAction = RoleAction::where('action_name', 'view_proposal')->first();

        // Super Admin gets all permissions
        if ($superAdminRole && $approveProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $superAdminRole->role_id,
                'role_action_id' => $approveProposalAction->id,
                'is_allowed' => true
            ]);
        }

        if ($superAdminRole && $createProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $superAdminRole->role_id,
                'role_action_id' => $createProposalAction->id,
                'is_allowed' => true
            ]);
        }

        if ($superAdminRole && $editProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $superAdminRole->role_id,
                'role_action_id' => $editProposalAction->id,
                'is_allowed' => true
            ]);
        }

        if ($superAdminRole && $deleteProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $superAdminRole->role_id,
                'role_action_id' => $deleteProposalAction->id,
                'is_allowed' => true
            ]);
        }

        if ($superAdminRole && $viewProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $superAdminRole->role_id,
                'role_action_id' => $viewProposalAction->id,
                'is_allowed' => true
            ]);
        }

        // Administrator gets approve_proposal permission
        if ($administratorRole && $approveProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $administratorRole->role_id,
                'role_action_id' => $approveProposalAction->id,
                'is_allowed' => true
            ]);
        }

        // User Outlet gets basic proposal permissions
        if ($userOutletRole && $createProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $userOutletRole->role_id,
                'role_action_id' => $createProposalAction->id,
                'is_allowed' => true
            ]);
        }

        if ($userOutletRole && $viewProposalAction) {
            DB::table('role_role_action')->insert([
                'role_id' => $userOutletRole->role_id,
                'role_action_id' => $viewProposalAction->id,
                'is_allowed' => true
            ]);
        }
    }
}
