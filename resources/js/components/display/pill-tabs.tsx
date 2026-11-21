import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

interface PillTab {
    key: string;
    label: string;
    href: string;
}

interface PillTabsProps {
    tabs: PillTab[];
    activeKey: string;
    ariaLabel: string;
}

/**
 * Segmented pill navigation (design.md §4.7): active = dark pill,
 * inactive = white with border. Scrolls horizontally on small screens.
 */
export function PillTabs({ tabs, activeKey, ariaLabel }: PillTabsProps) {
    return (
        <nav
            aria-label={ariaLabel}
            className="-mx-4 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0"
        >
            <div className="flex w-max gap-2">
                {tabs.map((tab) => {
                    const active = tab.key === activeKey;
                    return (
                        <Link
                            key={tab.key}
                            href={tab.href}
                            preserveScroll
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                'inline-flex h-9 items-center whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors',
                                active
                                    ? 'bg-[var(--color-dark)] text-white'
                                    : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-muted)]',
                            )}
                        >
                            {tab.label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
