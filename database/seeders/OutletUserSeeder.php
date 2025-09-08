<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Position;
use App\Models\StoreLocation;
use App\Models\Area;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OutletUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $position = Position::where('position_name', 'User Outlet')->first();
        $store = StoreLocation::first();
        $area = Area::first();

        if (!$position || !$store || !$area) {
            return; // dependensi belum lengkap
        }

        $outletUsers = [
            [
                'full_name' => 'Outlet Alpha',
                'employee_id' => 'EMP-002',
                'email' => 'outlet.alpha@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '081111111111',
                'position_id' => $position->position_id,
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'Outlet Beta',
                'employee_id' => 'EMP-003',
                'email' => 'outlet.beta@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '082222222222',
                'position_id' => $position->position_id,
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'Outlet Gamma',
                'employee_id' => 'EMP-004',
                'email' => 'outlet.gamma@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '083333333333',
                'position_id' => $position->position_id,
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
        ];

        foreach ($outletUsers as $data) {
            // Hindari duplikasi berdasarkan employee_id atau email
            User::updateOrCreate(
                ['employee_id' => $data['employee_id']],
                $data
            );
        }
    }
}
