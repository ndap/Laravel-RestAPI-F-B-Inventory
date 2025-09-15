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
        Expense::firstOrCreate(['expense_name' => 'Raw Material']);
        Expense::firstOrCreate(['expense_name' => 'Packaging']);
        Expense::firstOrCreate(['expense_name' => 'Utilities']);
        Expense::firstOrCreate(['expense_name' => 'Operational']);
        Expense::firstOrCreate(['expense_name' => 'Maintenance']);
        Expense::firstOrCreate(['expense_name' => 'Marketing']);
        Expense::firstOrCreate(['expense_name' => 'Miscellaneous']);
    }
}