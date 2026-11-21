<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
 * Expected matrix is written out by hand from PRD §2 / §2.1 and ARCHITECTURE §7.
 * It must NOT be derived from RoleSeeder, otherwise the test could never fail.
 */
const COMMON_VIEW = [
    'master.view', 'asset.view', 'receipt.view', 'ticket.view', 'maintenance.view',
    'loan.view', 'mutation.view', 'disposal.view', 'opname.view', 'contract.view',
];

dataset('expected_role_permissions', [
    'SUPER_ADMIN' => ['SUPER_ADMIN', [
        ...COMMON_VIEW, 'asset.view_all', 'master.manage', 'user.manage', 'settings.manage',
        'report.asset', 'report.unit', 'report.service', 'report.executive', 'report.export',
        'audit.view', 'audit.export', 'dashboard.executive',
    ]],
    'ADMIN_ASET' => ['ADMIN_ASET', [
        ...COMMON_VIEW, 'asset.view_all', 'asset.create', 'asset.update', 'asset.import',
        'asset.label_print', 'asset.cancel', 'receipt.manage', 'maintenance.schedule',
        'loan.process', 'mutation.request', 'mutation.process', 'disposal.propose',
        'opname.manage', 'opname.check', 'contract.manage', 'report.asset', 'report.export',
    ]],
    'PENANGGUNG_JAWAB_UNIT' => ['PENANGGUNG_JAWAB_UNIT', [
        ...COMMON_VIEW, 'receipt.confirm', 'ticket.create', 'ticket.confirm', 'loan.request',
        'loan.decide', 'mutation.request', 'mutation.receive', 'opname.check',
        'report.unit', 'report.export',
    ]],
    'STAF_UNIT' => ['STAF_UNIT', [
        'master.view', 'asset.view', 'ticket.view', 'ticket.create',
    ]],
    'TEKNISI_PEMELIHARAAN' => ['TEKNISI_PEMELIHARAAN', [
        ...COMMON_VIEW, 'asset.view_all', 'asset.update_technical', 'receipt.function_test',
        'ticket.process', 'maintenance.schedule', 'maintenance.record', 'disposal.recommend',
        'report.service', 'report.export',
    ]],
    'PEJABAT_PERSETUJUAN' => ['PEJABAT_PERSETUJUAN', [
        ...COMMON_VIEW, 'asset.view_all', 'mutation.approve', 'disposal.approve', 'opname.sign',
        'report.asset', 'report.unit', 'report.service', 'report.executive', 'report.export',
        'dashboard.executive',
    ]],
    'MANAJEMEN' => ['MANAJEMEN', [
        ...COMMON_VIEW, 'asset.view_all', 'mutation.approve', 'disposal.approve', 'opname.sign',
        'report.asset', 'report.unit', 'report.service', 'report.executive', 'report.export',
        'dashboard.executive',
    ]],
    'AUDITOR' => ['AUDITOR', [
        ...COMMON_VIEW, 'asset.view_all',
        'report.asset', 'report.unit', 'report.service', 'report.executive', 'report.export',
        'audit.view', 'audit.export', 'dashboard.executive',
    ]],
]);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('each role has exactly the permissions defined by the PRD matrix', function (string $roleName, array $expected) {
    $actual = Role::findByName($roleName, 'web')->permissions->pluck('name')->sort()->values()->all();

    expect($actual)->toEqual(collect($expected)->unique()->sort()->values()->all());
})->with('expected_role_permissions');

test('all architecture permissions exist in the database', function () {
    expect(Permission::pluck('name')->sort()->values()->all())
        ->toEqual(collect(RoleSeeder::allPermissions())->sort()->values()->all());
});

test('super admin cannot perform asset transactions or approvals', function (string $ability) {
    $user = User::factory()->create();
    $user->assignRole('SUPER_ADMIN');

    expect($user->can($ability))->toBeFalse();
})->with([
    'asset.create', 'asset.update', 'ticket.process', 'mutation.process',
    'mutation.approve', 'disposal.propose', 'disposal.approve', 'maintenance.record',
]);

test('auditor has no write permissions', function () {
    $writeSuffixes = '/\.(create|update|update_technical|manage|process|propose|recommend|approve|receive|decide|confirm|sign|cancel|import|record|schedule|request|check|function_test|label_print)$/';

    Role::findByName('AUDITOR', 'web')->permissions->pluck('name')
        ->each(fn (string $permission) => expect($permission)->not->toMatch($writeSuffixes));
});
