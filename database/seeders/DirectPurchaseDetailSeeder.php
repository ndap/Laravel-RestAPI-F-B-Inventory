<?php

namespace Database\Seeders;

use App\Models\DirectPurchase;
use App\Models\DirectPurchaseDetail;
use App\Models\Item;
use Illuminate\Database\Seeder;

class DirectPurchaseDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $purchases = DirectPurchase::all();
        $items = Item::take(10)->get();

        if ($purchases->isEmpty() || $items->isEmpty()) {
            return;
        }

        foreach ($purchases as $index => $purchase) {
            $detailCount = 2 + ($index % 3); // 2-4 baris
            $total = 0;

            for ($i = 0; $i < $detailCount; $i++) {
                $item = $items->get(($index + $i) % $items->count());
                $qty = ($i + 1) * 2; // 2, 4, 6, ...
                $price = $item->avg_price ?? 50000; // fallback harga
                $lineTotal = $qty * $price;

                DirectPurchaseDetail::create([
                    'direct_purchase_id' => $purchase->direct_purchase_id,
                    'item_id' => $item->item_id,
                    'quantity' => $qty,
                    'item_price' => $price,
                    'item_total_price' => $lineTotal,
                ]);

                $total += $lineTotal;
            }

            // Update total ke header
            $purchase->update(['total_dir_purch' => $total]);
        }
    }
}
