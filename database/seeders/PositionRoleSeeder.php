<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Position;
use App\Models\Role;
use App\Models\PositionRoleTrans;

class PositionRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get positions
        $areaManagerPosition = Position::where('position_name', 'Area Manager')->first();
        $userOutletPosition = Position::where('position_name', 'User Outlet')->first();
        $itHeadOfficePosition = Position::where('position_name', 'IT Head Office')->first();
        $accountingPosition = Position::where('position_name', 'Accounting')->first();
        $procurementPosition = Position::where('position_name', 'Procurement')->first();
        $supplyChainManagementPosition = Position::where('position_name', 'Supply Chain Management')->first();
        $supplyChangePosition = Position::where('position_name', 'Supply Change')->first();

        // Get action-based roles
        $approvedUserRole = Role::where('role_name', 'approved_user')->first();
        $rejectedUserRole = Role::where('role_name', 'rejected_user')->first();
        $deactivateUserRole = Role::where('role_name', 'deactivate_user')->first();
        $createPositionRole = Role::where('role_name', 'create_position')->first();
        $editPositionRole = Role::where('role_name', 'edit_position')->first();
        $deletePositionRole = Role::where('role_name', 'delete_position')->first();
        $deactivatePositionRole = Role::where('role_name', 'deactivate_position')->first();
        $activatePositionRole = Role::where('role_name', 'activate_position')->first();
        $createRoleRole = Role::where('role_name', 'create_role')->first();
        $editRoleRole = Role::where('role_name', 'edit_role')->first();
        $deleteRoleRole = Role::where('role_name', 'delete_role')->first();
        $createStoreLocationRole = Role::where('role_name', 'create_store_location')->first();
        $editStoreLocationRole = Role::where('role_name', 'edit_store_location')->first();
        $deleteStoreLocationRole = Role::where('role_name', 'delete_store_location')->first();
        $deactivateStoreLocationRole = Role::where('role_name', 'deactivate_store_location')->first();
        $activateStoreLocationRole = Role::where('role_name', 'activate_store_location')->first();
        $createAreaRole = Role::where('role_name', 'create_area')->first();
        $editAreaRole = Role::where('role_name', 'edit_area')->first();
        $deleteAreaRole = Role::where('role_name', 'delete_area')->first();
        $deactivateAreaRole = Role::where('role_name', 'deactivate_area')->first();
        $activateAreaRole = Role::where('role_name', 'activate_area')->first();
        $createMaterialRequestRole = Role::where('role_name', 'create_material_request')->first();
        $editMaterialRequestRole = Role::where('role_name', 'edit_material_request')->first();
        $deleteMaterialRequestRole = Role::where('role_name', 'delete_material_request')->first();
        $approvedAmMaterialRequestRole = Role::where('role_name', 'approved_am_material_request')->first();
        $rejectedMaterialRequestRole = Role::where('role_name', 'rejected_material_request')->first();
        $createMaterialRequestSummarizeRole = Role::where('role_name', 'create_material_request_summarize')->first();
        $editMaterialRequestSummarizeRole = Role::where('role_name', 'edit_material_request_summarize')->first();
        $deleteMaterialRequestSummarizeRole = Role::where('role_name', 'delete_material_request_summarize')->first();
        $approvedProcMaterialRequestSummarizeRole = Role::where('role_name', 'approved_proc_material_request_summarize')->first();
        $rejectedProcMaterialRequestSummarizeRole = Role::where('role_name', 'rejected_proc_material_request_summarize')->first();
        $createDirectPurchase = Role::where('role_name', 'create_direct_purchase')->first();
        $editDirectPurchase = Role::where('role_name', 'edit_direct_purchase')->first();
        $deleteDirectPurchase = Role::where('role_name', 'delete_direct_purchase')->first();
        $approvedAmDirectPurchase = Role::where('role_name', 'approved_am_direct_purchase')->first();
        $approvedScmDirectPurchase = Role::where('role_name', 'approved_scm_direct_purchase')->first();
        $approvedAccDirectPurchase = Role::where('role_name', 'approved_acc_direct_purchase')->first();
        $rejectedDirectPurchase = Role::where('role_name', 'rejected_direct_purchase')->first();
        $createStockOpname = Role::where('role_name', 'create_stock_opname')->first();
        $editStockOpname = Role::where('role_name', 'edit_stock_opname')->first();
        $deleteStockOpname = Role::where('role_name', 'delete_stock_opname')->first();
        $createWaste = Role::where('role_name', 'create_waste')->first();
        $editWaste = Role::where('role_name', 'edit_waste')->first();
        $deleteWaste = Role::where('role_name', 'delete_waste')->first();
        $approvedAmWaste = Role::where('role_name', 'approved_am_waste')->first();
        $approvedAccWaste = Role::where('role_name', 'approved_acc_waste')->first();
        $rejectedWaste = Role::where('role_name', 'rejected_waste')->first();
        $createTransferOut = Role::where('role_name', 'create_transfer_out')->first();
        $editTransferOut = Role::where('role_name', 'edit_transfer_out')->first();
        $deleteTransferOut = Role::where('role_name', 'delete_transfer_out')->first();
        $approveAmTransferOut = Role::where('role_name', 'approved_am_transfer_out')->first();
        $rejectedTransferOut = Role::where('role_name', 'rejected_transfer_out')->first();
        $createTransferIn = Role::where('role_name', 'create_transfer_in')->first();
        $editTransferIn = Role::where('role_name', 'edit_transfer_in')->first();
        $deleteTransferIn = Role::where('role_name', 'delete_transfer_in')->first();
        $approvedSCMTransferIn = Role::where('role_name', 'approved_scm_transfer_in')->first();
        $rejectedTransferIn = Role::where('role_name', 'rejected_transfer_in')->first();
        $createExpenseRole = Role::where('role_name', 'create_expense')->first();
        $editExpenseRole = Role::where('role_name', 'edit_expense')->first();
        $createItemRole = Role::where('role_name', 'create_item')->first();
        $editItemRole = Role::where('role_name', 'edit_item')->first();
        $createTransactionTypeRole = Role::where('role_name', 'create_transaction_type')->first();
        $editTransactionTypeRole = Role::where('role_name', 'edit_transaction_type')->first();
        $createUoMRole = Role::where('role_name', 'create_uom')->first();
        $editUoMRole = Role::where('role_name', 'edit_uom')->first();
        $createGrpoRole = Role::where('role_name', 'create_grpo')->first();
        $editGrpoRole = Role::where('role_name', 'edit_grpo')->first();
        $approvedScGrpoRole = Role::where('role_name', 'approved_sc_grpo')->first();
        $rejectedScGrpoRole = Role::where('role_name', 'rejected_sc_grpo')->first();
        $createRawMaterialRole = Role::where('role_name', 'create_raw_material')->first();
        $editRawMaterialRole = Role::where('role_name', 'edit_raw_material')->first();
        $viewRawMaterialRole = Role::where('role_name', 'view_raw_material')->first();
        $createMaterialProductRole = Role::where('role_name', 'create_material_product')->first();
        $editMaterialProductRole = Role::where('role_name', 'edit_material_product')->first();
        $deleteMaterialProductRole = Role::where('role_name', 'delete_material_product')->first();
        $viewMasterDataRole = Role::where('role_name', 'view_master_data')->first();
        $viewAdminSettingRole = Role::where('role_name', 'view_admin_setting')->first();


        // Area Manager permissions - can approve users and manage material requests
        $areaManagerPermissions = [
            $approvedUserRole, // Add user approval permission for Area Manager
            $rejectedUserRole, // Add user rejection permission for Area Manager
            $deactivateUserRole, // Add user deactivation permission for Area Manager
            $createMaterialRequestRole,
            $editMaterialRequestRole,
            $deleteMaterialRequestRole,
            $approvedAmMaterialRequestRole,
            $rejectedMaterialRequestRole,
            $createMaterialRequestSummarizeRole,
            $editMaterialRequestSummarizeRole,
            $deleteMaterialRequestSummarizeRole,
            $approvedAmDirectPurchase,
            $rejectedDirectPurchase,
            $approvedAmWaste,
            $rejectedWaste,
            $createTransferOut,
            $editTransferOut,
            $deleteTransferOut,
            $approveAmTransferOut,
            $rejectedTransferOut
        ];

        if ($areaManagerPosition) {
            foreach ($areaManagerPermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $areaManagerPosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        // User Outlet permissions - can create and edit material requests
        $userOutletPermissions = [
            $createMaterialRequestRole,
            $editMaterialRequestRole,
            $deleteMaterialRequestRole,
            $createDirectPurchase,
            $editDirectPurchase,
            $deleteDirectPurchase,
            $createStockOpname,
            $editStockOpname,
            $deleteStockOpname,
            $createWaste,
            $editWaste,
            $deleteWaste,
            $createTransferOut,
            $editTransferOut,
            $deleteTransferOut,
            $createTransferIn,
            $editTransferIn,
            $deleteTransferIn
        ];

        if ($userOutletPosition) {
            foreach ($userOutletPermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $userOutletPosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        $accountingPermissions = [
            $approvedAccDirectPurchase,
            $approvedAccWaste,
            $rejectedDirectPurchase,
            $rejectedWaste
        ];

        if ($accountingPosition) {
            foreach ($accountingPermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $accountingPosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        $supplyChangePermissions = [
            $approvedScGrpoRole,
            $rejectedScGrpoRole,
        ];

        if ($supplyChangePosition) {
            foreach ($supplyChangePermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $supplyChangePosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        // IT Head Office permissions - full admin access
        $itHeadOfficePermissions = [
            $approvedUserRole,
            $rejectedUserRole,
            $deactivateUserRole,
            $createPositionRole,
            $editPositionRole,
            $deletePositionRole,
            $deactivatePositionRole,
            $activatePositionRole,
            $createStoreLocationRole,
            $editStoreLocationRole,
            $deleteStoreLocationRole,
            $deactivateStoreLocationRole,
            $activateStoreLocationRole,
            $createRoleRole,
            $editRoleRole,
            $deleteRoleRole,
            $createAreaRole,
            $editAreaRole,
            $deleteAreaRole,
            $deactivateAreaRole,
            $activateAreaRole,
            $createExpenseRole,
            $editExpenseRole,
            $createItemRole,
            $editItemRole,
            $createTransactionTypeRole,
            $editTransactionTypeRole,
            $createUoMRole,
            $editUoMRole,
            $createGrpoRole,
            $editGrpoRole,
            $approvedScGrpoRole,
            $rejectedScGrpoRole,
            $createRawMaterialRole,
            $editRawMaterialRole,
            $viewRawMaterialRole,
            $createMaterialProductRole,
            $editMaterialProductRole,
            $deleteMaterialProductRole,
            $viewAdminSettingRole,
            $viewMasterDataRole
        ];

        if ($itHeadOfficePosition) {
            foreach ($itHeadOfficePermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $itHeadOfficePosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        // Procurement permissions - can approve users and manage material requests
        $procurementPermissions = [
            $approvedProcMaterialRequestSummarizeRole,
            $rejectedProcMaterialRequestSummarizeRole
        ];

        if ($procurementPosition) {
            foreach ($procurementPermissions as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $procurementPosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }

        $supplyChainManagementPermission = [
            $approvedScmDirectPurchase,
            $rejectedDirectPurchase,
            $approvedSCMTransferIn,
            $rejectedTransferIn
        ];

        if ($supplyChainManagementPosition) {
            foreach ($supplyChainManagementPermission as $role) {
                if ($role) {
                    PositionRoleTrans::create([
                        'position_id' => $supplyChainManagementPosition->position_id,
                        'role_id' => $role->role_id,
                        'is_allowed' => true
                    ]);
                }
            }
        }
    }
}
