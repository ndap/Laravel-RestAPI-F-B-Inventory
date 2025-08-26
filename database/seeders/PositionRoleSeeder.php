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
        $accounting = Position::where('position_name', 'accounting')->first();
        $procurementPosition = Position::where('position_name', 'Procurement')->first();
        $supplyChainManagementPosition = Position::where('position_name', 'Supply Chain Management')->first();

        // Get action-based roles
        $approveUserRole = Role::where('role_name', 'approve_user')->first();
        $rejectUserRole = Role::where('role_name', 'reject_user')->first();
        $createMaterialRequestRole = Role::where('role_name', 'create_material_request')->first();
        $editMaterialRequestRole = Role::where('role_name', 'edit_material_request')->first();
        $deleteMaterialRequestRole = Role::where('role_name', 'delete_material_request')->first();
        $approvedAmMaterialRequestRole = Role::where('role_name', 'approved_am_material_request')->first();
        $rejectedAmMaterialRequestRole = Role::where('role_name', 'rejected_am_material_request')->first();
        $createPositionRole = Role::where('role_name', 'create_position')->first();
        $editPositionRole = Role::where('role_name', 'edit_position')->first();
        $deletePositionRole = Role::where('role_name', 'delete_position')->first();
        $createStoreLocationRole = Role::where('role_name', 'create_store_location')->first();
        $editStoreLocationRole = Role::where('role_name', 'edit_store_location')->first();
        $deleteStoreLocationRole = Role::where('role_name', 'delete_store_location')->first();
        $deactivateStoreLocationRole = Role::where('role_name', 'deactivate_store_location')->first();
        $createRoleRole = Role::where('role_name', 'create_role')->first();
        $editRoleRole = Role::where('role_name', 'edit_role')->first();
        $deleteRoleRole = Role::where('role_name', 'delete_role')->first();
        $createAreaRole = Role::where('role_name', 'create_area')->first();
        $editAreaRole = Role::where('role_name', 'edit_area')->first();
        $deleteAreaRole = Role::where('role_name', 'delete_area')->first();
        $createDirectPurchase = Role::where('role_name', 'create_direct_purchase')->first();
        $editDirectPurchase = Role::where('role_name', 'edit_direct_purchase')->first();
        $deleteDirectPurchase = Role::where('role_name', 'delete_direct_purchase')->first();
        $approvedDirectPurchaseAm = Role::where('role_name', 'approve_direct_purchase_am')->first();
        $approvedDirectPurchaseScm = Role::where('role_name', 'approve_direct_purchase_scm')->first();
        $approvedDirectPurchaseAcc = Role::where('role_name', 'approve_direct_purchase_acc')->first();
        $rejectDirectPurchaseAm = Role::where('role_name', 'reject_direct_purchase_am')->first();
        $rejectDirectPurchaseScm = Role::where('role_name', 'reject_direct_purchase_scm')->first();
        $rejectDirectPurchaseAcc = Role::where('role_name', 'reject_direct_purchase_acc')->first();
        $createMaterialRequestSummarizeRole = Role::where('role_name', 'create_material_request_summarize')->first();
        $editMaterialRequestSummarizeRole = Role::where('role_name', 'edit_material_request_summarize')->first();
        $deleteMaterialRequestSummarizeRole = Role::where('role_name', 'delete_material_request_summarize')->first();
        $approvedProcMaterialRequestSummarizeRole = Role::where('role_name', 'approved_proc_material_request_summarize')->first();
        $rejectedProcMaterialRequestSummarizeRole = Role::where('role_name', 'rejected_proc_material_request_summarize')->first();
        $approveWasteAm = Role::where('role_name', 'approve_waste_am')->first();
        $approveWasteAcc = Role::where('role_name', 'approve_waste_acc')->first();
        $rejectWasteAm = Role::where('role_name', 'reject_waste_am')->first();
        $rejectWasteAcc = Role::where('role_name', 'reject_waste_acc')->first();
        $createStockOpname = Role::where('role_name', 'create_stock_opname')->first();
        $editStockOpname = Role::where('role_name', 'edit_stock_opname')->first();
        $deleteStockOpname = Role::where('role_name', 'delete_stock_opname')->first();
        $expenseViewRole = Role::where('role_name', 'expense_view')->first();
        $expenseManageRole = Role::where('role_name', 'expense_manage')->first();
        $itemViewRole = Role::where('role_name', 'item_view')->first();
        $itemManageRole = Role::where('role_name', 'item_manage')->first();
        $transactionTypeViewRole = Role::where('role_name', 'transaction_type_view')->first();
        $transactionTypeManageRole = Role::where('role_name', 'transaction_type_manage')->first();
        $uomViewRole = Role::where('role_name', 'uom_view')->first();
        $uomManageRole = Role::where('role_name', 'uom_manage')->first();
        $createTransferOut = Role::where('role_name', 'create_transfer_out')->first();
        $editTransferOut = Role::where('role_name', 'edit_transfer_out')->first();
        $deleteTransferOut = Role::where('role_name', 'delete_transfer_out')->first();
        $approveAmTransferOut = Role::where('role_name', 'approve_am_transfer_out')->first();
        $rejectAmTransferOut = Role::where('role_name', 'reject_am_transfer_out')->first();
        $createTransferIn = Role::where('role_name', 'create_transfer_in')->first();
        $editTransferIn = Role::where('role_name', 'edit_transfer_in')->first();
        $deleteTransferIn = Role::where('role_name', 'delete_transfer_in')->first();
        $approveSCMTransferIn = Role::where('role_name', 'approve_scm_transfer_in')->first();
        $rejectSCMTransferIn = Role::where('role_name', 'reject_scm_transfer_in')->first();
        $grpoView = Role::where('role_name', 'grpo_view')->first();
        $grpoCreate = Role::where('role_name', 'grpo_create')->first();
        $grpoEdit = Role::where('role_name', 'grpo_edit')->first();
        $approveGrpoSc = Role::where('role_name', 'approve_grpo_sc')->first();
        $rejectGrpoSc = Role::where('role_name', 'reject_grpo_sc')->first();


        // Area Manager permissions - can approve users and manage material requests
        $areaManagerPermissions = [
            $createMaterialRequestRole,
            $editMaterialRequestRole,
            $deleteMaterialRequestRole,
            $approvedAmMaterialRequestRole,
            $rejectedAmMaterialRequestRole,
            $createMaterialRequestSummarizeRole,
            $editMaterialRequestSummarizeRole,
            $deleteMaterialRequestSummarizeRole,
            $createTransferOut,
            $editTransferOut,
            $deleteTransferOut,
            $approveAmTransferOut,
            $rejectAmTransferOut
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
            $createStockOpname,
            $editStockOpname,
            $deleteStockOpname,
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

        // IT Head Office permissions - full admin access
        $itHeadOfficePermissions = [
            $approveUserRole,
            $rejectUserRole,
            $createMaterialRequestRole,
            $editMaterialRequestRole,
            $deleteMaterialRequestRole,
            $approvedAmMaterialRequestRole,
            $rejectedAmMaterialRequestRole,
            $createPositionRole,
            $editPositionRole,
            $deletePositionRole,
            $createStoreLocationRole,
            $editStoreLocationRole,
            $deleteStoreLocationRole,
            $deactivateStoreLocationRole,
            $createRoleRole,
            $editRoleRole,
            $deleteRoleRole,
            $createAreaRole,
            $editAreaRole,
            $deleteAreaRole,
            $createDirectPurchase,
            $editDirectPurchase,
            $deleteDirectPurchase,
            $approvedDirectPurchaseAm,
            $approvedDirectPurchaseScm,
            $approvedDirectPurchaseAcc,
            $rejectDirectPurchaseAm,
            $rejectDirectPurchaseScm,
            $rejectDirectPurchaseAcc,
            $createMaterialRequestSummarizeRole,
            $editMaterialRequestSummarizeRole,
            $deleteMaterialRequestSummarizeRole,
            $approvedProcMaterialRequestSummarizeRole,
            $rejectedProcMaterialRequestSummarizeRole,
            $approveWasteAm,
            $approveWasteAcc,
            $rejectWasteAm,
            $rejectWasteAcc,
            $createStockOpname,
            $editStockOpname,
            $deleteStockOpname,
            $expenseViewRole,
            $expenseManageRole,
            $itemViewRole,
            $itemManageRole,
            $transactionTypeViewRole,
            $transactionTypeManageRole,
            $uomViewRole,
            $uomManageRole,
            $createTransferOut,
            $editTransferOut,
            $deleteTransferOut,
            $approveAmTransferOut,
            $rejectAmTransferOut,
            $grpoView,
            $grpoCreate,
            $grpoEdit,
            $approveGrpoSc,
            $rejectGrpoSc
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
            $approveSCMTransferIn,
            $rejectSCMTransferIn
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
