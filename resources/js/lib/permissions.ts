import { User } from '@/types/models';

/**
 * Check if a user has a specific permission or role.
 * Super Admin always has full access.
 */
export function can(
    user: User | null | undefined,
    permission: string | string[],
    matchAll: boolean = false,
): boolean {
    if (!user) return false;

    // SUPER_ADMIN has access to everything
    if (user.roles?.includes('SUPER_ADMIN')) {
        return true;
    }

    const permissions = Array.isArray(permission) ? permission : [permission];
    const userPermissions = new Set(user.permissions || []);

    if (matchAll) {
        return permissions.every((p) => userPermissions.has(p));
    }

    return permissions.some((p) => userPermissions.has(p));
}

/**
 * Check if a user has one of the specified roles.
 */
export function hasRole(
    user: User | null | undefined,
    roles: string | string[],
): boolean {
    if (!user) return false;
    const targetRoles = Array.isArray(roles) ? roles : [roles];
    return targetRoles.some((r) => user.roles?.includes(r));
}
