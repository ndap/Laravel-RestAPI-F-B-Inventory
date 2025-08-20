<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ApproverUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'full_name' => 'IT Head Office',
            'employee_id' => 'EMP-001',
            'email' => 'kucing@haus.com',
            'password' => Hash::make('12345678'),
            'phone' => '081234567890',
            'position_id' => 'PST-002',
            'store_location_id' => 'STL-001',
            'isActive' => true,
            'created_at' => now(),
        ]);
    }
}
