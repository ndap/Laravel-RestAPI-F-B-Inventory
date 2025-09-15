<?php

namespace Database\Seeders;

use App\Models\UoM;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UoMSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $uoms = [
            // Berat / Massa
            ['uom_name' => 'Kilogram', 'isActive' => true],
            ['uom_name' => 'Gram', 'isActive' => true],
            ['uom_name' => 'Miligram', 'isActive' => true],
            ['uom_name' => 'Ton', 'isActive' => true],
            ['uom_name' => 'Ons', 'isActive' => true],
            ['uom_name' => 'Pound', 'isActive' => true],

            // Volume
            ['uom_name' => 'Liter', 'isActive' => true],
            ['uom_name' => 'Mililiter', 'isActive' => true],
            ['uom_name' => 'Gallon', 'isActive' => true],
            ['uom_name' => 'Drum', 'isActive' => true],

            // Unit / Pieces
            ['uom_name' => 'Pieces', 'isActive' => true],
            ['uom_name' => 'Pack', 'isActive' => true],
            ['uom_name' => 'Box', 'isActive' => true],
            ['uom_name' => 'Carton', 'isActive' => true],
            ['uom_name' => 'Dozen', 'isActive' => true],
            ['uom_name' => 'Tray', 'isActive' => true],

            // Packaging / Retail
            ['uom_name' => 'Bottle', 'isActive' => true],
            ['uom_name' => 'Can', 'isActive' => true],
            ['uom_name' => 'Sachet', 'isActive' => true],
            ['uom_name' => 'Cup', 'isActive' => true],
            ['uom_name' => 'Bag', 'isActive' => true],
            ['uom_name' => 'Roll', 'isActive' => true],
            ['uom_name' => 'Slice', 'isActive' => true],
        ];


        foreach ($uoms as $uom) {
            UoM::create($uom);
        }
    }
}
