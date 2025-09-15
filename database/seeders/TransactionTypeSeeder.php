<?php

namespace Database\Seeders;

use App\Models\TransactionType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TransactionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'type_name' => 'Purchase',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Sales',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Transfer',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Production',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Adjustment',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Purchase Return',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Sales Return',
                'isActive'  => true,
            ],
            [
                'type_name' => 'Waste',
                'isActive'  => true,
            ],
        ];

        foreach ($types as $type) {
            TransactionType::create($type);
        }
    }
}
