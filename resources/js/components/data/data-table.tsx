import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { Paginator } from '@/types/models';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Search } from 'lucide-react';
import React from 'react';

export interface Column<T> {
    header: string;
    accessorKey?: keyof T | string;
    cell?: (item: T) => React.ReactNode;
    className?: string;
}

interface DataTableProps<T> {
    columns: Column<T>[];
    paginator?: Paginator<T>;
    data?: T[];
    searchPlaceholder?: string;
    searchValue?: string;
    onSearchChange?: (val: string) => void;
    filters?: React.ReactNode;
    actions?: React.ReactNode;
    mobileCardRender?: (item: T) => React.ReactNode;
    emptyText?: string;
    className?: string;
}

export function DataTable<T extends { id?: number | string }>({
    columns,
    paginator,
    data: directData,
    searchPlaceholder = 'Cari data...',
    searchValue,
    onSearchChange,
    filters,
    actions,
    mobileCardRender,
    emptyText = 'Tidak ada data ditemukan.',
    className,
}: DataTableProps<T>) {
    const items = paginator ? paginator.data : directData || [];

    return (
        <div className={cn('space-y-4', className)}>
            {/* Toolbar: search keeps a fixed, usable width; filters wrap on their own row */}
            <div className="flex flex-col gap-3 lg:flex-row lg:items-start">
                {onSearchChange && (
                    <div className="relative w-full lg:w-80 lg:shrink-0">
                        <Search
                            aria-hidden="true"
                            className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]"
                        />
                        <input
                            type="search"
                            aria-label={searchPlaceholder}
                            placeholder={searchPlaceholder}
                            value={searchValue || ''}
                            onChange={(e) => onSearchChange(e.target.value)}
                            className="h-9 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-9 pr-3 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                        />
                    </div>
                )}
                {filters && (
                    <div className="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                        {filters}
                    </div>
                )}
                {actions && (
                    <div className="flex shrink-0 items-center gap-2">
                        {actions}
                    </div>
                )}
            </div>

            {/* Desktop Table View */}
            <div className="hidden overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white sm:block">
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left">
                        <thead>
                            <tr className="border-b border-[var(--color-border-strong)] bg-white">
                                {columns.map((col, idx) => (
                                    <th
                                        key={idx}
                                        className={cn(
                                            'px-4 py-3.5 text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]',
                                            col.className,
                                        )}
                                    >
                                        {col.header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)]">
                            {items.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={columns.length}
                                        className="py-8 text-center text-sm text-[var(--color-text-muted)]"
                                    >
                                        {emptyText}
                                    </td>
                                </tr>
                            ) : (
                                items.map((item, rowIdx) => (
                                    <tr
                                        key={item.id ?? rowIdx}
                                        className="h-[52px] transition-colors hover:bg-[var(--color-surface-muted)]"
                                    >
                                        {columns.map((col, colIdx) => (
                                            <td
                                                key={colIdx}
                                                className={cn(
                                                    'px-4 py-3 align-middle text-sm text-[var(--color-text)]',
                                                    col.className,
                                                )}
                                            >
                                                {col.cell
                                                    ? col.cell(item)
                                                    : col.accessorKey
                                                      ? String(
                                                            (
                                                                item as Record<
                                                                    string,
                                                                    unknown
                                                                >
                                                            )[
                                                                col.accessorKey as string
                                                            ] ?? '-',
                                                        )
                                                      : null}
                                            </td>
                                        ))}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Mobile Card View (< 640px) */}
            <div className="space-y-3 sm:hidden">
                {items.length === 0 ? (
                    <Card className="py-6 text-center text-sm text-[var(--color-text-muted)]">
                        {emptyText}
                    </Card>
                ) : (
                    items.map((item, idx) => (
                        <div key={item.id ?? idx}>
                            {mobileCardRender ? (
                                mobileCardRender(item)
                            ) : (
                                <Card className="space-y-2 p-4">
                                    {columns.map((col, colIdx) => (
                                        <div
                                            key={colIdx}
                                            className="flex items-center justify-between text-xs"
                                        >
                                            <span className="font-medium text-[var(--color-text-muted)]">
                                                {col.header}:
                                            </span>
                                            <span className="font-medium text-[var(--color-text)]">
                                                {col.cell
                                                    ? col.cell(item)
                                                    : col.accessorKey
                                                      ? String(
                                                            (
                                                                item as Record<
                                                                    string,
                                                                    unknown
                                                                >
                                                            )[
                                                                col.accessorKey as string
                                                            ] ?? '-',
                                                        )
                                                      : null}
                                            </span>
                                        </div>
                                    ))}
                                </Card>
                            )}
                        </div>
                    ))
                )}
            </div>

            {/* Pagination */}
            {paginator && paginator.total > 0 && (
                <div className="flex flex-col items-center justify-between gap-3 pt-2 text-xs text-[var(--color-text-muted)] sm:flex-row">
                    <div>
                        Menampilkan{' '}
                        <span className="font-semibold tabular-nums text-[var(--color-text)]">
                            {paginator.from ?? 0}
                        </span>{' '}
                        –{' '}
                        <span className="font-semibold tabular-nums text-[var(--color-text)]">
                            {paginator.to ?? 0}
                        </span>{' '}
                        dari{' '}
                        <span className="font-semibold tabular-nums text-[var(--color-text)]">
                            {paginator.total}
                        </span>{' '}
                        data
                    </div>

                    <div className="flex items-center gap-1">
                        <Button
                            variant="icon"
                            size="icon"
                            disabled={!paginator.prev_page_url}
                            aria-label="Halaman sebelumnya"
                            asChild={Boolean(paginator.prev_page_url)}
                        >
                            {paginator.prev_page_url ? (
                                <Link href={paginator.prev_page_url}>
                                    <ChevronLeft className="h-4 w-4" />
                                </Link>
                            ) : (
                                <ChevronLeft className="h-4 w-4" />
                            )}
                        </Button>
                        <Button
                            variant="icon"
                            size="icon"
                            disabled={!paginator.next_page_url}
                            aria-label="Halaman berikutnya"
                            asChild={Boolean(paginator.next_page_url)}
                        >
                            {paginator.next_page_url ? (
                                <Link href={paginator.next_page_url}>
                                    <ChevronRight className="h-4 w-4" />
                                </Link>
                            ) : (
                                <ChevronRight className="h-4 w-4" />
                            )}
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
