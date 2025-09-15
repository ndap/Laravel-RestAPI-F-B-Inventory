<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $actions = [
            'approved_user',
            'rejected_user',
            'deactivate_user',
            'create_position',
            'edit_position',
            'delete_position',
            'deactivate_position',
            'activate_position',
            'create_role',
            'edit_role',
            'delete_role',
            'create_store_location',
            'edit_store_location',
            'delete_store_location',
            'deactivate_store_location',
            'activate_store_location',
            'create_area',
            'edit_area',
            'delete_area',
            'deactivate_area',
            'activate_area',
            'create_material_request',
            'edit_material_request',
            'delete_material_request',
            'approved_am_material_request',
            'rejected_material_request',
            'create_material_request_summarize',
            'edit_material_request_summarize',
            'delete_material_request_summarize',
            'approved_proc_material_request_summarize',
            'rejected_proc_material_request_summarize',
            'create_direct_purchase',
            'edit_direct_purchase',
            'delete_direct_purchase',
            'approved_am_direct_purchase',
            'approved_scm_direct_purchase',
            'approved_acc_direct_purchase',
            'rejected_direct_purchase',
            'create_stock_opname',
            'edit_stock_opname',
            'delete_stock_opname',
            'create_waste',
            'edit_waste',
            'delete_waste',
            'approved_am_waste',
            'approved_acc_waste',
            'rejected_waste',
            'create_transfer_out',
            'edit_transfer_out',
            'delete_transfer_out',
            'approved_am_transfer_out',
            'rejected_transfer_out',
            'create_transfer_in',
            'edit_transfer_in',
            'delete_transfer_in',
            'approved_scm_transfer_in',
            'rejected_transfer_in',
            'create_expense',
            'edit_expense',
            'create_item',
            'edit_item',
            'create_transaction_type',
            'edit_transaction_type',
            'create_uom',
            'edit_uom',
            'create_grpo',
            'edit_grpo',
            'approved_sc_grpo',
            'rejected_sc_grpo',
            'create_raw_material',
            'edit_raw_material',
            'view_raw_material',
            'create_material_product',
            'edit_material_product',
            'delete_material_product',
            'view_master_data',
            'view_admin_setting'
        ];

        foreach ($actions as $action) {
            Role::firstOrCreate(['role_name' => $action]);
        }
    }
}
