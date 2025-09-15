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
                'full_name' => 'Hikaru Nagi User outlet',
                'employee_id' => 'EMP-002',
                'email' => 'user@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '081111111111',
                'position_id' => 'PST-00001',
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'Aitsu Tsukasa AM',
                'employee_id' => 'EMP-003',
                'email' => 'am@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '082222222222',
                'position_id' => 'PST-00003',
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'Maria Ozawa Procurement',
                'employee_id' => 'EMP-004',
                'email' => 'procurement@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '083333333333',
                'position_id' => 'PST-00004',
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'Hitomi Tanaka SCM',
                'employee_id' => 'EMP-005',
                'email' => 'scm@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '084444444444',
                'position_id' => 'PST-00006',
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],[
                'full_name' => 'Takamura Accounting',
                'employee_id' => 'EMP-006',
                'email' => 'accounting@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '085555555555',
                'position_id' => 'PST-00005',
                'store_location_id' => $store->store_location_id,
                'area_id' => $area->area_id,
                'isActive' => true,
                'created_at' => now(),
            ],
            [
                'full_name' => 'SIKASIKJOS',
                'employee_id' => 'EMP-007',
                'email' => 'acc@haus.com',
                'password' => Hash::make('12345678'),
                'phone' => '082222222222',
                'position_id' => 'PST-00007',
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
