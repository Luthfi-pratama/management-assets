import { User } from '@/types/models';
import { Link, router } from '@inertiajs/react';
import * as DropdownMenu from '@radix-ui/react-dropdown-menu';
import { ChevronDown, LogOut, Shield, User as UserIcon } from 'lucide-react';
import React from 'react';

interface UserMenuProps {
    user: User | null;
}

export const UserMenu: React.FC<UserMenuProps> = ({ user }) => {
    if (!user) return null;

    const initials = user.name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();

    const roleName = user.roles?.[0]
        ? user.roles[0].replace(/_/g, ' ')
        : 'Pengguna';

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <DropdownMenu.Root>
            <DropdownMenu.Trigger asChild>
                <button
                    type="button"
                    className="flex items-center gap-2.5 rounded-full p-1 transition-colors hover:bg-[var(--color-surface-muted)] focus:outline-none"
                    aria-label="Menu pengguna"
                >
                    <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-dark)] text-xs font-semibold text-white">
                        {initials}
                    </div>
                    <div className="hidden flex-col text-left md:flex">
                        <span className="max-w-[130px] truncate text-sm font-semibold leading-tight text-[var(--color-text)]">
                            {user.name}
                        </span>
                        <span className="text-[10px] font-medium uppercase tracking-wider text-[var(--color-text-muted)]">
                            {roleName}
                        </span>
                    </div>
                    <ChevronDown className="hidden h-4 w-4 text-[var(--color-text-muted)] md:block" />
                </button>
            </DropdownMenu.Trigger>

            <DropdownMenu.Portal>
                <DropdownMenu.Content
                    align="end"
                    sideOffset={8}
                    className="animate-in fade-in-0 zoom-in-95 z-50 w-56 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-1.5 shadow-pop"
                >
                    <div className="mb-1 border-b border-[var(--color-border)] px-3 py-2">
                        <div className="truncate text-xs font-semibold text-[var(--color-text)]">
                            {user.name}
                        </div>
                        <div className="truncate text-[11px] text-[var(--color-text-muted)]">
                            {user.email}
                        </div>
                    </div>

                    <DropdownMenu.Item asChild>
                        <Link
                            href="/profile"
                            className="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-muted)] focus:outline-none"
                        >
                            <UserIcon className="h-4 w-4 text-[var(--color-text-secondary)]" />
                            <span>Profil Akun</span>
                        </Link>
                    </DropdownMenu.Item>

                    {user.roles?.includes('SUPER_ADMIN') && (
                        <DropdownMenu.Item asChild>
                            <Link
                                href="/design-system"
                                className="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-muted)] focus:outline-none"
                            >
                                <Shield className="h-4 w-4 text-[var(--color-text-secondary)]" />
                                <span>Design System</span>
                            </Link>
                        </DropdownMenu.Item>
                    )}

                    <DropdownMenu.Separator className="my-1 h-px bg-[var(--color-border)]" />

                    <DropdownMenu.Item
                        onSelect={handleLogout}
                        className="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-xs font-medium text-[var(--color-danger)] hover:bg-[var(--color-danger-soft)] focus:outline-none"
                    >
                        <LogOut className="h-4 w-4 text-[var(--color-danger)]" />
                        <span>Keluar</span>
                    </DropdownMenu.Item>
                </DropdownMenu.Content>
            </DropdownMenu.Portal>
        </DropdownMenu.Root>
    );
};
