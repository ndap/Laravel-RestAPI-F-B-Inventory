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
        $areaAll = Area::where('area_name', 'All')->first();
        $areaJakartaPusat = Area::where('area_name', 'Jakarta Pusat')->first();
        $areaJakartaTimur = Area::where('area_name', 'Jakarta Timur')->first();
        $areaJakartaBarat = Area::where('area_name', 'Jakarta Barat')->first();
        $areaJakartaSelatan = Area::where('area_name', 'Jakarta Selatan')->first();
        $areaJakartaUtara = Area::where('area_name', 'Jakarta Utara')->first();
        $areaBogor = Area::where('area_name', 'Bogor')->first();
        $areaDepok = Area::where('area_name', 'Depok')->first();
        $areaTangerang = Area::where('area_name', 'Tangerang')->first();
        $areaTangerangSelatan = Area::where('area_name', 'Tangerang Selatan')->first();
        $areaBekasi = Area::where('area_name', 'Bekasi')->first();
        $areaCianjur = Area::where('area_name', 'Cianjur')->first();
        $areaCimahi = Area::where('area_name', 'Cimahi')->first();
        $areaCirebon = Area::where('area_name', 'Cirebon')->first();
        $areaCikarang = Area::where('area_name', 'Cikarang')->first();
        $areaCikarangSelatan = Area::where('area_name', 'Cikarang Selatan')->first();
        $areaCikarangUtara = Area::where('area_name', 'Cikarang Utara')->first();
        $areaCikarangBarat = Area::where('area_name', 'Cikarang Barat')->first();
        $areaBandung = Area::where('area_name', 'Bandung')->first();
        $areaTasikmalaya = Area::where('area_name', 'Tasikmalaya')->first();
        $areaBanjar = Area::where('area_name', 'Banjar')->first();
        $areaSukabumi = Area::where('area_name', 'Sukabumi')->first();
        $areaSurabaya = Area::where('area_name', 'Surabaya')->first();



        $locations = [
            ['area' => $areaJakartaPusat, 'store_name' => 'Haus! Thamrin', 'store_address' => 'Gedung Sarinah, Jl. MH Thamrin, Jakarta Pusat'],
            ['area' => $areaJakartaTimur, 'store_name' => 'Haus! Jatinegara', 'store_address' => 'Jl. Cipinang Muara No. 4, Jatinegara, Jakarta Timur'],
            ['area' => $areaJakartaBarat, 'store_name' => 'Haus! Cengkareng', 'store_address' => 'Jl. Menceng Raya No. 29, Cengkareng, Jakarta Barat'],
            ['area' => $areaJakartaSelatan, 'store_name' => 'Haus! Kemang', 'store_address' => 'Jl. Bangka Raya No. 29, Kemang, Jakarta Selatan'],
            ['area' => $areaJakartaUtara, 'store_name' => 'Haus! Muara Karang', 'store_address' => 'Jl. Muara Karang Raya No. 85, Penjaringan, Jakarta Utara'],
            ['area' => $areaBogor, 'store_name' => 'Haus! Bogor Barat', 'store_address' => 'Jl. Raya Dramaga No. 10, Bogor Barat, Bogor'],
            ['area' => $areaDepok, 'store_name' => 'Haus! Grand Depok City', 'store_address' => 'Grand Depok City, Ruko Waterpar No.3, Jl. Boulevard Grand Depok City, Sukmajaya, Depok'],
            ['area' => $areaTangerang, 'store_name' => 'Haus! Gading Serpong', 'store_address' => 'Jl. Danau Kelapa Dua Raya No. 8, Gading Serpong, Tangerang'],
            ['area' => $areaTangerangSelatan, 'store_name' => 'Haus! BSD', 'store_address' => 'Jl. Anggrek Loka No. 3A, BSD, Serpong, Tangerang Selatan'],
            ['area' => $areaBekasi, 'store_name' => 'Haus! Bekasi Utara', 'store_address' => 'Jl. Pondok Ungu Permai Blok GG 7 No. 25, Bekasi Utara, Bekasi'],
            ['area' => $areaCikarang, 'store_name' => 'Haus! Cikarang (Graha Asri)', 'store_address' => 'Jl. Citanduy Raya No. 34 (Graha Asri), Simpangan, Cikarang'],
            ['area' => $areaCikarangSelatan, 'store_name' => 'Haus! Cikarang (Simpangan)', 'store_address' => 'Jl. Citanduy Raya No. 34, Simpangan, Cikarang'],
            ['area' => $areaCikarangUtara, 'store_name' => 'Haus! Cikarang Industri', 'store_address' => 'Area Industri Cikarang (listing cabang Industri)'],
            ['area' => $areaCikarangBarat, 'store_name' => 'Haus! Cikarang Barat', 'store_address' => 'Jl. Citanduy Raya No. 34 (Graha Asri) - representative branch'],
            ['area' => $areaCianjur, 'store_name' => 'Haus! Cianjur', 'store_address' => 'Jl. KH Asnawi No. 58, Solokpandan, Cianjur'],
            ['area' => $areaCimahi, 'store_name' => 'Haus! Cimahi', 'store_address' => 'Jl. Raden Demang Hardjakusumah (Cibabat) / Perumnas area, Cimahi'],
            ['area' => $areaCirebon, 'store_name' => 'Haus! Cirebon (Ciremai)', 'store_address' => 'Jl. Ciremai Raya No. 67B, Harjamukti, Cirebon'],
            ['area' => $areaBandung, 'store_name' => 'Haus! Dipatiukur (Bandung)', 'store_address' => 'Jl. Dipatiukur No. 43 (Dipatiukur area), Bandung'],
            ['area' => $areaTasikmalaya, 'store_name' => 'Haus! Unsil (Tasikmalaya)', 'store_address' => 'Jl. Siliwangi No. 45 (dekat UNSIL), Tasikmalaya'],
            ['area' => $areaBanjar, 'store_name' => 'Haus! Banjar Wijaya', 'store_address' => 'Jl. Wijaya Kusuma / Ruko Azores B7/14, Banjar Wijaya, Tangerang (Banjar area listing)'],
            ['area' => $areaSukabumi, 'store_name' => 'Haus! Cikole (Sukabumi)', 'store_address' => 'Jl. Ir. H. Juanda No. 52, Cikole, Sukabumi'],
            ['area' => $areaSurabaya, 'store_name' => 'Haus! Mulyosari (Surabaya)', 'store_address' => 'Jl. Raya Mulyosari No. 284, Mulyorejo, Surabaya'],
        ];

        foreach ($locations as $loc) {
            if (!isset($loc['area']) || !$loc['area']) {
                continue;
            }

            StoreLocation::create([
                'area_id' => $loc['area']->area_id,
                'store_name' => $loc['store_name'],
                'store_address' => $loc['store_address'],
            ]);
        }
    }
}
