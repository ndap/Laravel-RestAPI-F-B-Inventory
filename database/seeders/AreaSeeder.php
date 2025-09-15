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
            ['area_name' => 'All'],
            ['area_name' => 'Jakarta Pusat'],
            ['area_name' => 'Jakarta Timur'],
            ['area_name' => 'Jakarta Barat'],
            ['area_name' => 'Jakarta Selatan'],
            ['area_name' => 'Jakarta Utara'],
            ['area_name' => 'Bogor'],
            ['area_name' => 'Depok'],
            ['area_name' => 'Tangerang'],
            ['area_name' => 'Tangerang Selatan'],
            ['area_name' => 'Bekasi'],
            ['area_name' => 'Cianjur'],
            ['area_name' => 'Cimahi'],
            ['area_name' => 'Cirebon'],
            ['area_name' => 'Cikarang'],
            ['area_name' => 'Cikarang Selatan'],
            ['area_name' => 'Cikarang Utara'],
            ['area_name' => 'Cikarang Barat'],
            ['area_name' => 'Bandung'],
            ['area_name' => 'Cimahi'],
            ['area_name' => 'Tasikmalaya'],
            ['area_name' => 'Cirebon'],
            ['area_name' => 'Banjar'],
            ['area_name' => 'Sukabumi'],
            ['area_name' => 'Surabaya'],

        ];

        foreach ($areas as $area) {
            Area::create($area);
        }
    }
}
