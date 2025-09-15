<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Position;

class PositionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $positions = [
            'User Outlet',
            'IT Head Office',
            'Area Manager',
            'Procurement',
            'Accounting',
            'Supply Chain Management',
            'Supply Change',
            'Accounting'
        ];

        foreach ($positions as $name) {
            Position::create([
                'position_name' => $name,
                'isActive' => true,
                'created_by_user' => 'SYSTEM',
            ]);
        }
    }
}
