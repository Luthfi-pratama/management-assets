import { Button } from '@/components/ui/button';
import { getFilteredNavigation } from '@/lib/navigation';
import { can } from '@/lib/permissions';
import { cn } from '@/lib/utils';
import { User } from '@/types/models';
import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import React from 'react';
import { DynamicIcon } from './dynamic-icon';

interface SidebarProps {
    user: User | null;
    className?: string;
    onItemClick?: () => void;
}

export const Sidebar: React.FC<SidebarProps> = ({
    user,
    className,
    onItemClick,
}) => {
    const { url, props } = usePage();
    const badges =
        (props as unknown as { badges?: Record<string, number> }).badges || {};
    const navGroups = getFilteredNavigation(user);
    const canCreateAsset = can(user, 'asset.create');

    const isItemActive = (href: string, exact?: boolean) => {
        if (exact) {
            return url === href;
        }
        return url.startsWith(href);
    };

    return (
        <aside
            className={cn(
                'flex h-full w-[240px] flex-shrink-0 flex-col border-r border-[var(--color-border)] bg-white',
                className,
            )}
        >
            {/* Logo Brand Header */}
            <div className="flex h-[72px] items-center border-b border-[var(--color-border)] px-6">
                <Link href="/dashboard" className="flex items-center gap-2.5">
                    <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--color-brand)] text-sm font-bold tracking-wide text-white">
                        SA
                    </div>
                    <div>
                        <div className="text-base font-bold leading-none tracking-tight text-[var(--color-text)]">
                            SIM-Aset RSUD
                        </div>
                        <div className="mt-0.5 text-[10px] font-semibold uppercase tracking-widest text-[var(--color-text-muted)]">
                            Manajemen Aset
                        </div>
                    </div>
                </Link>
            </div>

            {/* Sidebar Content */}
            <div className="flex-1 space-y-6 overflow-y-auto px-4 py-4">
                {/* Conditional Orange Pill Button "+ Tambah Aset" */}
                {canCreateAsset && (
                    <div className="px-1">
                        <Button
                            variant="primary"
                            className="h-10 w-full justify-center text-sm"
                            asChild
                        >
                            <Link href="/assets/create">
                                <Plus className="mr-1 h-4 w-4" />
                                <span>Tambah Aset</span>
                            </Link>
                        </Button>
                    </div>
                )}

                {/* Nav Groups */}
                {navGroups.map((group, groupIdx) => (
                    <div key={groupIdx} className="space-y-1">
                        <div className="mb-1.5 select-none px-3 text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-text-muted)]">
                            {group.title}
                        </div>
                        <div className="space-y-0.5">
                            {group.items.map((item, itemIdx) => {
                                const active = isItemActive(
                                    item.href,
                                    item.exact,
                                );

                                return (
                                    <Link
                                        key={itemIdx}
                                        href={item.href}
                                        onClick={onItemClick}
                                        className={cn(
                                            'group flex h-10 items-center justify-between rounded-[var(--radius-md)] px-3 text-sm transition-colors',
                                            active
                                                ? 'bg-[var(--color-surface-muted)] font-semibold text-[var(--color-text)]'
                                                : 'hover:bg-[var(--color-surface-muted)]/70 font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-text)]',
                                        )}
                                    >
                                        <div className="flex items-center gap-2.5">
                                            <DynamicIcon
                                                name={item.icon}
                                                className={cn(
                                                    'h-[18px] w-[18px] transition-colors',
                                                    active
                                                        ? 'text-[var(--color-primary)]'
                                                        : 'text-[var(--color-text-muted)] group-hover:text-[var(--color-text)]',
                                                )}
                                            />
                                            <span>{item.title}</span>
                                        </div>

                                        {/* Badge if any */}
                                        {item.badgeKey &&
                                            (badges[item.badgeKey] ?? 0) >
                                                0 && (
                                                <span className="flex h-5 min-w-5 items-center justify-center rounded-[6px] bg-[var(--color-accent)] px-1 text-[10px] font-semibold tabular-nums text-white">
                                                    {badges[item.badgeKey]}
                                                </span>
                                            )}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </div>

            {/* Footer RSUD info */}
            <div className="border-t border-[var(--color-border)] p-4 text-center text-[11px] text-[var(--color-text-muted)]">
                RSUD &copy; 2026 • v1.0
            </div>
        </aside>
    );
};
