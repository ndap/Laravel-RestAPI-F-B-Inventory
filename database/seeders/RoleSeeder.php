<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $actions = [
            'approve_user',
            'reject_user',
            'create_material_request',
            'edit_material_request',
            'delete_material_request',
            'approved_am_material_request',
            'rejected_am_material_request',
            'create_position',
            'edit_position',
            'delete_position',
            'create_store_location',
            'edit_store_location',
            'delete_store_location',
            'deactivate_store_location',
            'create_role',
            'edit_role',
            'delete_role',
            'create_area',
            'edit_area',
            'delete_area',
            'create_material_request_summarize',
            'edit_material_request_summarize',
            'delete_material_request_summarize',
            'approved_proc_material_request_summarize',
            'rejected_proc_material_request_summarize',
            'create_direct_purchase',
            'edit_direct_purchase',
            'delete_direct_purchase',
            'approve_direct_purchase_am',
            'approve_direct_purchase_scm',
            'approve_direct_purchase_acc',
            'reject_direct_purchase_am',
            'reject_direct_purchase_scm',
            'reject_direct_purchase_acc',
            'approve_waste_am',
            'approve_waste_acc',
            'reject_waste_am',
            'reject_waste_acc',
            'create_stock_opname',
            'edit_stock_opname',
            'delete_stock_opname',
            'expense_view',
            'expense_manage',
            'item_view',
            'item_manage',
            'transaction_type_view',
            'transaction_type_manage',
            'uom_view',
            'uom_manage',
            'create_transfer_out',
            'edit_transfer_out',
            'delete_transfer_out',
            'approve_am_transfer_out',
            'reject_am_transfer_out',
            'create_transfer_in',
            'edit_transfer_in',
            'delete_transfer_in',
            'approve_scm_transfer_in',
            'reject_scm_transfer_in',
            'grpo_view',
            'grpo_create',
            'grpo_edit',
            'approve_grpo_sc',
            'reject_grpo_sc',
        ];

        foreach ($actions as $action) {
            Role::firstOrCreate(['role_name' => $action]);
        }
    }
}
