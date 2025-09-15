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
            $literUom = UoM::where('uom_name', 'Liter')->firstOrFail();
            $pieceUom = UoM::where('uom_name', 'Pieces')->firstOrFail();
            $purchaseType = TransactionType::where('type_name', 'Purchase')->firstOrFail();

            $items = [
                // Bahan Pokok
                ['item_name' => 'Sugar', 'isActive' => true],
                ['item_name' => 'Coffee', 'isActive' => true],
                ['item_name' => 'Tea', 'isActive' => true],
                ['item_name' => 'Rice', 'isActive' => true],
                ['item_name' => 'Flour', 'isActive' => true],
                ['item_name' => 'Salt', 'isActive' => true],
                ['item_name' => 'Cooking Oil', 'isActive' => true],

                // Protein
                ['item_name' => 'Chicken Breast', 'isActive' => true],
                ['item_name' => 'Beef', 'isActive' => true],
                ['item_name' => 'Fish', 'isActive' => true],
                ['item_name' => 'Eggs', 'isActive' => true],

                // Sayuran
                ['item_name' => 'Onion', 'isActive' => true],
                ['item_name' => 'Garlic', 'isActive' => true],
                ['item_name' => 'Tomato', 'isActive' => true],
                ['item_name' => 'Potato', 'isActive' => true],
                ['item_name' => 'Carrot', 'isActive' => true],

                // Minuman & Pelengkap
                ['item_name' => 'Mineral Water', 'isActive' => true],
                ['item_name' => 'Soft Drink', 'isActive' => true],
                ['item_name' => 'Milk', 'isActive' => true],
                ['item_name' => 'Butter', 'isActive' => true],
                ['item_name' => 'Cheese', 'isActive' => true],
            ];

            foreach ($items as $itemData) {
                // Create Item
                $item = Item::create($itemData);

                // Default pake Kilogram, tapi bisa fleksibel kalo mau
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
