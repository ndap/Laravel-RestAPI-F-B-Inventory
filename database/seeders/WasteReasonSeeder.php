<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WasteReason;

class WasteReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'waste_name' => 'Expired',
                'created_by_id' => 'EMP-001',
                'created_at' => now(),
                'isActive' => true,
            ],
            [
                'waste_name' => 'Broken',
                'created_by_id' => 'EMP-001',
                'created_at' => now(),
                'isActive' => true,
            ],
            [
                'waste_name' => 'Lost',
                'created_by_id' => 'EMP-001',
                'created_at' => now(),
                'isActive' => true,
            ],
        ];

        foreach ($data as $item) {
            WasteReason::create($item);
        }
    }
}
