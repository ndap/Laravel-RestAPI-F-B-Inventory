<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\StoreLocation;
use App\Models\Area;

class StoreLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $areaJakarta = Area::where('area_name', 'Jakarta')->first();
        $areaBandung = Area::where('area_name', 'Bandung')->first();
        $areaSurabaya = Area::where('area_name', 'Surabaya')->first();

        StoreLocation::create([
            'store_location_id' => StoreLocation::generateStoreLocationId(),
            'area_id' => $areaJakarta->area_id,
            'store_name' => 'Haus Jakarta 1',
            'store_address' => 'Jl. Sudirman No. 1, Jakarta'
        ]);
        StoreLocation::create([
            'store_location_id' => StoreLocation::generateStoreLocationId(),
            'area_id' => $areaBandung->area_id,
            'store_name' => 'Haus Bandung 1',
            'store_address' => 'Jl. Asia Afrika No. 10, Bandung'
        ]);
        StoreLocation::create([
            'store_location_id' => StoreLocation::generateStoreLocationId(),
            'area_id' => $areaSurabaya->area_id,
            'store_name' => 'Haus Surabaya 1',
            'store_address' => 'Jl. Basuki Rahmat No. 5, Surabaya'
        ]);
    }
}
