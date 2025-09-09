<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        $this->call([
            ExpenseSeeder::class,
            AreaSeeder::class,
            StoreLocationSeeder::class,
            RoleSeeder::class,
            PositionSeeder::class,
            PositionRoleSeeder::class,
            ApproverUserSeeder::class,
            OutletUserSeeder::class,
            UoMSeeder::class,
            TransactionTypeSeeder::class,
            ItemSeeder::class,
            WasteReasonSeeder::class,
            // MaterialRequestSeeder::class, // Fourth - Material Requests must exist before Details
            // MaterialRequestDetailSeeder::class, // Fifth - Details depend on Material Requests and Items
            // PurchaseOrderSeeder::class, // Sixth - Purchase Orders depend on Items
            // DirectPurchaseSeeder::class,
            // DirectPurchaseDetailSeeder::class,
        ]);
    }
}
