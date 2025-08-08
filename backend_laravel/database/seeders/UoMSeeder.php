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
            [
                'uom_name' => 'Kilogram',
                'isActive' => true
            ],
            [
                'uom_name' => 'Gram',
                'isActive' => true
            ],
            [
                'uom_name' => 'Liter',
                'isActive' => true
            ]
        ];

        foreach ($uoms as $uom) {
            UoM::create($uom);
        }
    }
}
