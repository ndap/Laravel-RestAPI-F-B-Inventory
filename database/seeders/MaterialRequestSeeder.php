<?php

namespace Database\Seeders;

use App\Models\MaterialRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class MaterialRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing users for foreign key references
        $users = User::where('isActive', true)->get();

        if ($users->isEmpty()) {
            return;
        }

        $materialRequests = [
            [
                'requested_date' => Carbon::now()->subDays(10)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
                'reason' => 'Stok bahan baku habis untuk produksi minggu ini',
                'status' => 'pending',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(10),
                'updated_at' => Carbon::now()->subDays(10),
                'isSubmission' => true,
            ],
            [
                'requested_date' => Carbon::now()->subDays(8)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
                'reason' => 'Persiapan stok untuk event khusus bulan depan',
                'status' => 'approved',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(8),
                'updated_at' => Carbon::now()->subDays(6),
                'approved_am_by_id' => $users->count() > 1 ? $users->skip(1)->first()->employee_id : $users->first()->employee_id,
                'approved_am_at' => Carbon::now()->subDays(6),
                'isSubmission' => true,
            ],
            [
                'requested_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
                'reason' => 'Restocking item yang sering digunakan',
                'status' => 'rejected',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subDays(3),
                'rejected_by_id' => $users->count() > 1 ? $users->skip(1)->first()->employee_id : $users->first()->employee_id,
                'rejected_at' => Carbon::now()->subDays(3),
                'rejected_reason' => 'Budget tidak mencukupi untuk periode ini',
                'isSubmission' => true,
            ],
            [
                'requested_date' => Carbon::now()->subDays(3)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(12)->format('Y-m-d'),
                'reason' => 'Penambahan stok untuk outlet baru',
                'status' => 'pending',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(3),
                'updated_at' => Carbon::now()->subDays(3),
                'isSubmission' => true,
            ],
            [
                'requested_date' => Carbon::now()->subDays(1)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(15)->format('Y-m-d'),
                'reason' => 'Stok safety untuk mengantisipasi lonjakan permintaan',
                'status' => 'draft',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(1),
                'updated_at' => Carbon::now()->subDays(1),
                'isSubmission' => false,
            ],
            [
                'requested_date' => Carbon::now()->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(20)->format('Y-m-d'),
                'reason' => 'Replacement untuk item yang expired',
                'status' => 'approved',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
                'approved_am_by_id' => $users->count() > 1 ? $users->skip(1)->first()->employee_id : $users->first()->employee_id,
                'approved_am_at' => Carbon::now(),
                'isSubmission' => true,
            ],
            [
                'requested_date' => Carbon::now()->addDays(1)->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(25)->format('Y-m-d'),
                'reason' => 'Persiapan stok untuk promosi besar-besaran',
                'status' => 'draft',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
                'isSubmission' => false,
            ],
            [
                'requested_date' => Carbon::now()->subDays(15)->format('Y-m-d'),
                'due_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
                'reason' => 'Urgent request untuk mengatasi kekurangan stok',
                'status' => 'approved',
                'created_by_id' => $users->first()->employee_id,
                'created_at' => Carbon::now()->subDays(15),
                'updated_at' => Carbon::now()->subDays(13),
                'approved_am_by_id' => $users->count() > 1 ? $users->skip(1)->first()->employee_id : $users->first()->employee_id,
                'approved_am_at' => Carbon::now()->subDays(13),
                'isSubmission' => true,
            ],
        ];

        foreach ($materialRequests as $requestData) {
            MaterialRequest::create($requestData);
        }
    }
}
