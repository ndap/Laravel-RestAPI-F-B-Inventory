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
            ['area_name' => 'Jakarta'],
            ['area_name' => 'Bandung'],
            ['area_name' => 'Surabaya'],
            ['area_name' => 'All'],
        ];

        foreach ($areas as $area) {
            Area::create($area);
        }
    }
}
