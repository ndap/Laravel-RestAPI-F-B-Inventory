<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Area;

class AreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $areas = [
            ['area_id' => 'AREA-001', 'area_name' => 'Jakarta'],
            ['area_id' => 'AREA-002', 'area_name' => 'Bandung'],
            ['area_id' => 'AREA-003', 'area_name' => 'Surabaya'],
        ];

        foreach ($areas as $area) {
            Area::create($area);
        }
    }
}
