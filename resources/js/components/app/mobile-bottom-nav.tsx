import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/react';
import { Boxes, LayoutDashboard, ScanLine, Wrench } from 'lucide-react';
import React from 'react';

export const MobileBottomNav: React.FC = () => {
    const { url } = usePage();

    const items = [
        { label: 'Beranda', href: '/dashboard', icon: LayoutDashboard },
        { label: 'Aset', href: '/assets', icon: Boxes },
        { label: 'Scan QR', href: '/scan', icon: ScanLine },
        { label: 'Tiket', href: '/tickets', icon: Wrench },
    ];

    return (
        <nav
            className="fixed bottom-0 left-0 right-0 z-40 flex h-16 items-center justify-around border-t border-[var(--color-border)] bg-white px-2 sm:hidden"
            aria-label="Navigasi bawah mobile"
        >
            {items.map((item, idx) => {
                const Icon = item.icon;
                const active = url.startsWith(item.href);

                return (
                    <Link
                        key={idx}
                        href={item.href}
                        className={cn(
                            'flex flex-1 flex-col items-center justify-center py-1 transition-colors',
                            active
                                ? 'font-semibold text-[var(--color-primary)]'
                                : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]',
                        )}
                    >
                        <Icon className="h-5 w-5" />
                        <span className="mt-1 text-[10px]">{item.label}</span>
                    </Link>
                );
            })}
        </nav>
    );
};
