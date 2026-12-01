import { StatusBadge } from '@/components/display/status-badge';
import { getFilteredNavigation } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import { User } from '@/types/models';
import { router } from '@inertiajs/react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { Boxes, CornerDownLeft, Search, X } from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import { DynamicIcon } from './dynamic-icon';

interface AssetSearchHit {
    id: number;
    inventory_code: string;
    name: string;
    serial_number: string | null;
    status: string;
    unit_name: string | null;
    room_name: string | null;
    subcategory_name: string | null;
    url: string;
}

interface CommandSearchProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    user: User | null;
}

export const CommandSearch: React.FC<CommandSearchProps> = ({
    open,
    onOpenChange,
    user,
}) => {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<AssetSearchHit[]>([]);
    const [loading, setLoading] = useState(false);

    // Register global Ctrl+K / Cmd+K shortcut
    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                onOpenChange(!open);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [open, onOpenChange]);

    // Fetch matching assets when query changes
    useEffect(() => {
        if (!open) {
            return;
        }

        const trimmed = query.trim();
        if (!trimmed) {
            setResults([]);
            setLoading(false);
            return;
        }

        const controller = new AbortController();
        setLoading(true);

        const timeout = setTimeout(() => {
            fetch(route('assets.search', { q: trimmed }), {
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            })
                .then((res) => (res.ok ? res.json() : { results: [] }))
                .then((data: { results?: AssetSearchHit[] }) => {
                    setResults(data.results ?? []);
                })
                .catch(() => {
                    // Ignore aborts
                })
                .finally(() => setLoading(false));
        }, 200);

        return () => {
            clearTimeout(timeout);
            controller.abort();
        };
    }, [query, open]);

    const navMatches = useMemo(() => {
        const items = getFilteredNavigation(user).flatMap((g) => g.items);
        const q = query.trim().toLowerCase();
        if (!q) {
            return items.slice(0, 6);
        }
        return items
            .filter((item) => item.title.toLowerCase().includes(q))
            .slice(0, 6);
    }, [user, query]);

    const goTo = (url: string) => {
        onOpenChange(false);
        setQuery('');
        router.visit(url);
    };

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/40" />
                <DialogPrimitive.Content className="fixed left-1/2 top-[12%] z-50 w-[calc(100%-2rem)] max-w-xl -translate-x-1/2 overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white shadow-pop">
                    <DialogPrimitive.Title className="sr-only">
                        Pencarian Cepat Aset dan Menu
                    </DialogPrimitive.Title>
                    <DialogPrimitive.Description className="sr-only">
                        Ketik kode inventaris, nama aset, nomor seri, atau nama
                        menu.
                    </DialogPrimitive.Description>

                    <div className="flex items-center gap-3 border-b border-[var(--color-border)] px-4 py-3">
                        <Search className="h-4 w-4 shrink-0 text-[var(--color-text-muted)]" />
                        <input
                            autoFocus
                            type="text"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari aset (kode, nama, nomor seri) atau menu..."
                            className="w-full border-0 bg-transparent p-0 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:outline-none focus:ring-0"
                        />
                        <DialogPrimitive.Close asChild>
                            <button
                                type="button"
                                aria-label="Tutup pencarian"
                                className="rounded-md p-1 text-[var(--color-text-muted)] hover:bg-[var(--color-surface-muted)]"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </DialogPrimitive.Close>
                    </div>

                    <div className="max-h-[380px] overflow-y-auto p-2">
                        {query.trim() !== '' && (
                            <div className="mb-3">
                                <div className="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                    Aset {loading ? '(Mencari…)' : ''}
                                </div>
                                {results.length === 0 && !loading ? (
                                    <div className="px-3 py-3 text-xs text-[var(--color-text-muted)]">
                                        Tidak ada aset ditemukan untuk &ldquo;
                                        {query.trim()}&rdquo;.
                                    </div>
                                ) : (
                                    <div className="space-y-0.5">
                                        {results.map((asset) => (
                                            <button
                                                key={asset.id}
                                                type="button"
                                                onClick={() => goTo(asset.url)}
                                                className="flex w-full items-center justify-between gap-3 rounded-[var(--radius-md)] px-3 py-2 text-left transition-colors hover:bg-[var(--color-surface-muted)]"
                                            >
                                                <div className="flex min-w-0 items-center gap-3">
                                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--color-surface-muted)] text-[var(--color-text-secondary)]">
                                                        <Boxes className="h-4 w-4" />
                                                    </div>
                                                    <div className="min-w-0">
                                                        <div className="truncate text-sm font-medium text-[var(--color-text)]">
                                                            {asset.name}
                                                        </div>
                                                        <div className="truncate font-mono text-xs text-[var(--color-text-muted)]">
                                                            {
                                                                asset.inventory_code
                                                            }{' '}
                                                            •{' '}
                                                            {asset.room_name ||
                                                                asset.unit_name ||
                                                                '-'}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div className="flex shrink-0 items-center gap-2">
                                                    <StatusBadge
                                                        type="asset"
                                                        value={asset.status}
                                                    />
                                                    <CornerDownLeft className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
                                                </div>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {navMatches.length > 0 && (
                            <div>
                                <div className="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                    Navigasi Cepat
                                </div>
                                <div className="space-y-0.5">
                                    {navMatches.map((item) => (
                                        <button
                                            key={item.href}
                                            type="button"
                                            onClick={() => goTo(item.href)}
                                            className={cn(
                                                'flex w-full items-center justify-between rounded-[var(--radius-md)] px-3 py-2 text-left text-sm text-[var(--color-text-secondary)] transition-colors hover:bg-[var(--color-surface-muted)] hover:text-[var(--color-text)]',
                                            )}
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <DynamicIcon
                                                    name={item.icon}
                                                    className="h-4 w-4 text-[var(--color-text-muted)]"
                                                />
                                                <span>{item.title}</span>
                                            </div>
                                            <CornerDownLeft className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
};
