<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemUoMTypeTrans;
use App\Models\UoM;
use App\Models\TransactionType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            // Get UoM and Transaction Type references
            $kgUom = UoM::where('uom_name', 'Kilogram')->firstOrFail();
            $gramUom = UoM::where('uom_name', 'Gram')->firstOrFail();
            $purchaseType = TransactionType::where('type_name', 'Purchase')->firstOrFail();

            $items = [
                [
                    'item_name' => 'Sugar',
                    'isActive' => true
                ],
                [
                    'item_name' => 'Coffee',
                    'isActive' => true
                ],
                [
                    'item_name' => 'Tea',
                    'isActive' => true
                ],
                [
                    'item_name' => 'Rice',
                    'isActive' => true
                ],
            ];

            foreach ($items as $itemData) {
                // Create Item
                $item = Item::create($itemData);

                // Create ItemUoMTypeTrans - menggunakan UoM Kilogram sebagai default
                ItemUoMTypeTrans::create([
                    'item_id' => $item->item_id,
                    'uom_id' => $kgUom->uom_id,
                    'transaction_type_id' => $purchaseType->transaction_type_id,
                    'isActive' => true
                ]);

                Log::info("Created item: {$item->item_id} with UoM and Transaction Type");
            }
        } catch (\Exception $e) {
            Log::error("Error in ItemSeeder: " . $e->getMessage());
            throw $e;
        }
    }
}
