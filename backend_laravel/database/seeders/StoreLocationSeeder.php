<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class StoreLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('store_location')->insert([
            [
                'area_id' => 1,
                'store_name' => 'Haus Jakarta 1',
                'store_address' => 'Jl. Sudirman No. 1, Jakarta'
            ],
            [
                'area_id' => 2,
                'store_name' => 'Haus Bandung 1',
                'store_address' => 'Jl. Asia Afrika No. 10, Bandung'
            ],
            [
                'area_id' => 3,
                'store_name' => 'Haus Surabaya 1',
                'store_address' => 'Jl. Basuki Rahmat No. 5, Surabaya'
            ],
        ]);
    }
}
