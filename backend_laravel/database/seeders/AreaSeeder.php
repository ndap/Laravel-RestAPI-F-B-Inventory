<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class AreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('area')->insert([
            ['area_name' => 'Jakarta'],
            ['area_name' => 'Bandung'],
            ['area_name' => 'Surabaya'],
        ]);
    }
}
