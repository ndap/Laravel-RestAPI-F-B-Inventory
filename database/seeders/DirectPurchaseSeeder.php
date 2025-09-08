<?php

namespace Database\Seeders;

use App\Models\DirectPurchase;
use App\Models\Expense;
use App\Models\StoreLocation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class DirectPurchaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('isActive', true)->first();
        $expense = Expense::first();
        $store = StoreLocation::first();

        if (!$user || !$expense || !$store) {
            // Dependensi belum siap, skip agar tidak gagal
            return;
        }

        $rows = [
            [
                'purchase_date' => Carbon::now()->subDays(7)->format('Y-m-d'),
                'purchase_store_name' => 'Toko Bangunan Maju Jaya',
                'expense_id' => $expense->expense_id,
                'total_dir_purch' => 0, // akan diupdate oleh detail seeder
                'notes' => 'Pembelian material renovasi kecil',
                'status' => 'pending',
                'store_id' => $store->store_location_id,
                'created_by_id' => $user->employee_id,
                'created_at' => Carbon::now()->subDays(7),
                'updated_at' => Carbon::now()->subDays(7),
                'isInterface' => false,
            ],
            [
                'purchase_date' => Carbon::now()->subDays(3)->format('Y-m-d'),
                'purchase_store_name' => 'CV Elektronika Sejahtera',
                'expense_id' => $expense->expense_id,
                'total_dir_purch' => 0,
                'notes' => 'Pembelian alat ukur dan adaptor',
                'status' => 'approved',
                'store_id' => $store->store_location_id,
                'created_by_id' => $user->employee_id,
                'created_at' => Carbon::now()->subDays(3),
                'updated_at' => Carbon::now()->subDays(2),
                'approved_am_by_id' => $user->employee_id,
                'approved_am_at' => Carbon::now()->subDays(2),
                'approved_scm_by_id' => $user->employee_id,
                'approved_scm_at' => Carbon::now()->subDays(2),
                'approved_acc_by_id' => $user->employee_id,
                'approved_acc_at' => Carbon::now()->subDays(1),
                'isInterface' => true,
            ],
            [
                'purchase_date' => Carbon::now()->subDays(1)->format('Y-m-d'),
                'purchase_store_name' => 'UD Sumber Rejeki',
                'expense_id' => $expense->expense_id,
                'total_dir_purch' => 0,
                'notes' => 'Pembelian kebutuhan buffer stok',
                'status' => 'reject',
                'store_id' => $store->store_location_id,
                'created_by_id' => $user->employee_id,
                'created_at' => Carbon::now()->subDays(1),
                'updated_at' => Carbon::now()->subDays(1),
                'rejected_by_id' => $user->employee_id,
                'rejected_at' => Carbon::now()->subDays(1),
                'rejected_reason' => 'Tidak sesuai kategori pengeluaran',
                'isInterface' => false,
            ],
        ];

        foreach ($rows as $data) {
            DirectPurchase::create($data);
        }
    }
}
