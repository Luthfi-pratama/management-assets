<?php

use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

dataset('role_permissions', function () {
    $data = [];
    foreach (RoleSeeder::rolePermissions() as $role => $permissions) {
        $data[$role] = [$role, $permissions];
    }

    return $data;
});

test('every role has exactly the permissions according to PRD and architecture specification', function (string $roleName, array $expectedPermissions) {
    $role = Role::findByName($roleName, 'web');

    expect($role)->not->toBeNull();

    $assignedPermissions = $role->permissions->pluck('name')->sort()->values()->all();
    $expected = collect($expectedPermissions)->sort()->values()->all();

    expect($assignedPermissions)->toEqual($expected);
})->with('role_permissions');

test('super admin has all permissions', function () {
    $role = Role::findByName('SUPER_ADMIN', 'web');
    $allMapped = RoleSeeder::rolePermissions()['SUPER_ADMIN'];

    expect($role->permissions->count())->toBe(count($allMapped));
});

test('auditor has zero write permissions', function () {
    $role = Role::findByName('AUDITOR', 'web');
    $permissions = $role->permissions->pluck('name');

    foreach ($permissions as $perm) {
        expect($perm)->not->toMatch('/\.(create|update|manage|process|propose|recommend|approve|receive|decide|confirm|sign|cancel|import|record|schedule)$/');
    }
});
