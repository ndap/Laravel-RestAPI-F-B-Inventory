<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\Item;
use Carbon\Carbon;

class PurchaseOrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [
            ['code' => 'V001', 'name' => 'PT Supplier Utama'],
            ['code' => 'V002', 'name' => 'CV Mitra Jaya'],
            ['code' => 'V003', 'name' => 'UD Maju Bersama'],
            ['code' => 'V004', 'name' => 'PT Global Supply'],
            ['code' => 'V005', 'name' => 'CV Sukses Mandiri'],
        ];

        $statuses = ['pending', 'approved', 'completed', 'cancelled'];

        // Get some items for purchase order details
        $items = Item::take(10)->get();

        if ($items->isEmpty()) {
            $this->command->warn('No items found. Please run ItemSeeder first.');
            return;
        }

        for ($i = 1; $i <= 20; $i++) {
            $vendor = $vendors[array_rand($vendors)];
            $status = $statuses[array_rand($statuses)];
            $purchaseDate = Carbon::now()->subDays(rand(1, 90));

            $purchaseOrder = PurchaseOrder::create([
                'purchase_date' => $purchaseDate,
                'vendor_code' => $vendor['code'],
                'vendor_name' => $vendor['name'],
                'status' => $status,
            ]);

            // Create 1-5 purchase order details for each purchase order
            $detailCount = rand(1, 5);
            for ($j = 1; $j <= $detailCount; $j++) {
                $item = $items->random();
                $quantity = rand(10, 100);
                $remainingQty = $status === 'completed' ? 0 : rand(0, $quantity);

                PurchaseOrderDetail::create([
                    'purchase_order_id' => $purchaseOrder->purchase_order_id,
                    'item_id' => $item->item_id,
                    'quantity' => $quantity,
                    'remaining_qty' => $remainingQty,
                    'UoM' => $item->UoM ?? 'PCS',
                ]);
            }
        }

        $this->command->info('Purchase Order seeder completed successfully!');
    }
}
