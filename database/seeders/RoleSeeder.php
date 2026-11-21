<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * All permissions known to the system (ARCHITECTURE §7).
     *
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return [
            'master.view',
            'master.manage',
            'user.manage',
            'settings.manage',
            'asset.view',
            'asset.view_all',
            'asset.create',
            'asset.update',
            'asset.update_technical',
            'asset.import',
            'asset.label_print',
            'asset.cancel',
            'receipt.view',
            'receipt.manage',
            'receipt.function_test',
            'receipt.confirm',
            'ticket.view',
            'ticket.create',
            'ticket.process',
            'ticket.confirm',
            'maintenance.view',
            'maintenance.schedule',
            'maintenance.record',
            'loan.view',
            'loan.request',
            'loan.decide',
            'loan.process',
            'mutation.view',
            'mutation.request',
            'mutation.process',
            'mutation.approve',
            'mutation.receive',
            'disposal.view',
            'disposal.propose',
            'disposal.recommend',
            'disposal.approve',
            'opname.view',
            'opname.manage',
            'opname.check',
            'opname.sign',
            'contract.view',
            'contract.manage',
            'report.asset',
            'report.unit',
            'report.service',
            'report.executive',
            'report.export',
            'audit.view',
            'audit.export',
            'dashboard.executive',
        ];
    }

    /**
     * Role and permission mapping according to PRD §2 & §2.1 and ARCHITECTURE §7.
     *
     * SUPER_ADMIN intentionally has no transaction permissions (segregation of duties):
     * it manages master data, users, configuration and the audit log, and can only read the rest.
     *
     * @return array<string, list<string>>
     */
    public static function rolePermissions(): array
    {
        return [
            'SUPER_ADMIN' => [
                'master.view',
                'master.manage',
                'user.manage',
                'settings.manage',
                'asset.view',
                'asset.view_all',
                'receipt.view',
                'ticket.view',
                'maintenance.view',
                'loan.view',
                'mutation.view',
                'disposal.view',
                'opname.view',
                'contract.view',
                'report.asset',
                'report.unit',
                'report.service',
                'report.executive',
                'report.export',
                'audit.view',
                'audit.export',
                'dashboard.executive',
            ],

            'ADMIN_ASET' => [
                'master.view',
                'asset.view',
                'asset.view_all',
                'asset.create',
                'asset.update',
                'asset.import',
                'asset.label_print',
                'asset.cancel',
                'receipt.view',
                'receipt.manage',
                'ticket.view',
                'maintenance.view',
                'maintenance.schedule',
                'loan.view',
                'loan.process',
                'mutation.view',
                'mutation.request',
                'mutation.process',
                'disposal.view',
                'disposal.propose',
                'opname.view',
                'opname.manage',
                'opname.check',
                'contract.view',
                'contract.manage',
                'report.asset',
                'report.export',
            ],

            'PENANGGUNG_JAWAB_UNIT' => [
                'master.view',
                'asset.view',
                'receipt.view',
                'receipt.confirm',
                'ticket.view',
                'ticket.create',
                'ticket.confirm',
                'maintenance.view',
                'loan.view',
                'loan.request',
                'loan.decide',
                'mutation.view',
                'mutation.request',
                'mutation.receive',
                'disposal.view',
                'opname.view',
                'opname.check',
                'contract.view',
                'report.unit',
                'report.export',
            ],

            'STAF_UNIT' => [
                'master.view',
                'asset.view',
                'ticket.view',
                'ticket.create',
            ],

            'TEKNISI_PEMELIHARAAN' => [
                'master.view',
                'asset.view',
                'asset.view_all',
                'asset.update_technical',
                'receipt.view',
                'receipt.function_test',
                'ticket.view',
                'ticket.process',
                'maintenance.view',
                'maintenance.schedule',
                'maintenance.record',
                'loan.view',
                'mutation.view',
                'disposal.view',
                'disposal.recommend',
                'opname.view',
                'contract.view',
                'report.service',
                'report.export',
            ],

            'PEJABAT_PERSETUJUAN' => [
                'master.view',
                'asset.view',
                'asset.view_all',
                'receipt.view',
                'ticket.view',
                'maintenance.view',
                'loan.view',
                'mutation.view',
                'mutation.approve',
                'disposal.view',
                'disposal.approve',
                'opname.view',
                'opname.sign',
                'contract.view',
                'report.asset',
                'report.unit',
                'report.service',
                'report.executive',
                'report.export',
                'dashboard.executive',
            ],

            'MANAJEMEN' => [
                'master.view',
                'asset.view',
                'asset.view_all',
                'receipt.view',
                'ticket.view',
                'maintenance.view',
                'loan.view',
                'mutation.view',
                'mutation.approve',
                'disposal.view',
                'disposal.approve',
                'opname.view',
                'opname.sign',
                'contract.view',
                'report.asset',
                'report.unit',
                'report.service',
                'report.executive',
                'report.export',
                'dashboard.executive',
            ],

            'AUDITOR' => [
                'master.view',
                'asset.view',
                'asset.view_all',
                'receipt.view',
                'ticket.view',
                'maintenance.view',
                'loan.view',
                'mutation.view',
                'disposal.view',
                'opname.view',
                'contract.view',
                'report.asset',
                'report.unit',
                'report.service',
                'report.executive',
                'report.export',
                'audit.view',
                'audit.export',
                'dashboard.executive',
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rolePermissions = self::rolePermissions();

        // 1. Create every permission, including ones not yet assigned to a role
        foreach (self::allPermissions() as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // 2. Create roles and sync permissions
        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($permissions);
        }
    }
}
