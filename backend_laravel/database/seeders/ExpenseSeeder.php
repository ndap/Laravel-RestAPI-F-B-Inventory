<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Expense;

class ExpenseSeeder extends Seeder
{
    public function run()
    {
        Expense::firstOrCreate(['expense_name' => 'Inventory']);
        Expense::firstOrCreate(['expense_name' => 'Non inventory']);
    }
}