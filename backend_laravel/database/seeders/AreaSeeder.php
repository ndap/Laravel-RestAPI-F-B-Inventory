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
        $areas = ['Jakarta', 'Bandung', 'Surabaya'];
        foreach ($areas as $name) {
            Area::create([
                'area_id' => Area::generateAreaId(),
                'area_name' => $name,
            ]);
        }
    }
}
