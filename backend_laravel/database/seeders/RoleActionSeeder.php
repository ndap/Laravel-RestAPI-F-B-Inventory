<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\RoleAction;

class RoleActionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $actions = [
            'approve_proposal',
            'create_proposal',
            'edit_proposal',
            'delete_proposal',
            'view_proposal'
        ];

        foreach ($actions as $action) {
            RoleAction::create([
                'action_name' => $action,
            ]);
        }
    }
}
