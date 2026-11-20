import { CardMuted } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ChevronRight, LucideIcon } from 'lucide-react';
import React from 'react';

export interface ActionListItem {
    icon: LucideIcon;
    count: number | string;
    label: string;
    href?: string;
    variant?: 'neutral' | 'warning' | 'danger' | 'info';
}

interface ActionListProps {
    title?: string;
    items: ActionListItem[];
    className?: string;
}

export const ActionList: React.FC<ActionListProps> = ({
    title = 'Perlu Tindakan',
    items,
    className,
}) => {
    return (
        <CardMuted className={cn('space-y-2 p-4', className)}>
            {title && (
                <div className="mb-3 px-1 text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                    {title}
                </div>
            )}
            <div className="divide-y divide-[var(--color-border)]">
                {items.map((item, idx) => {
                    const Icon = item.icon;
                    const content = (
                        <div className="group flex cursor-pointer items-center justify-between rounded-lg px-1 py-3 transition-colors hover:bg-white/60">
                            <div className="flex items-center gap-3">
                                <div className="shadow-xs flex h-10 w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-white text-[var(--color-text)]">
                                    <Icon className="h-5 w-5 text-[var(--color-text-secondary)]" />
                                </div>
                                <div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        <span className="font-semibold tabular-nums text-[var(--color-text)]">
                                            {item.count}
                                        </span>{' '}
                                        aset
                                    </div>
                                    <div className="text-sm font-medium text-[var(--color-text)]">
                                        {item.label}
                                    </div>
                                </div>
                            </div>
                            <ChevronRight className="h-4 w-4 text-[var(--color-text-muted)] transition-transform group-hover:translate-x-0.5 group-hover:text-[var(--color-text)]" />
                        </div>
                    );

                    if (item.href) {
                        return (
                            <Link key={idx} href={item.href} className="block">
                                {content}
                            </Link>
                        );
                    }

                    return <div key={idx}>{content}</div>;
                })}
            </div>
        </CardMuted>
    );
};
