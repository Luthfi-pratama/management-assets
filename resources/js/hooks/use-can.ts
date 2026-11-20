import { can, hasRole } from '@/lib/permissions';
import { PageProps } from '@/types/models';
import { usePage } from '@inertiajs/react';

export function useCan() {
    const { auth } = usePage<PageProps>().props;

    return {
        user: auth.user,
        can: (permission: string | string[], matchAll = false) =>
            can(auth.user, permission, matchAll),
        hasRole: (roles: string | string[]) => hasRole(auth.user, roles),
    };
}
