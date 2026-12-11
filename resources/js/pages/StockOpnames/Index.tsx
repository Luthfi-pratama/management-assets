import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

interface OpnameRow {
    id: number;
    number: string;
    name: string;
    period_start: string | null;
    period_end: string | null;
    status: string;
    status_label: string;
    items_count: number;
    checked_count: number;
    progress_pct: number;
    creator_name: string | null;
}

interface IndexProps {
    opnames: Paginator<OpnameRow>;
    filters: { search: string; status: string };
    options: { statuses: Array<{ value: string; label: string }> };
    can: { manage: boolean };
}

export default function StockOpnamesIndex({
    opnames,
    filters: initialFilters,
    options,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('stock-opnames.index'),
        initialFilters,
    );

    const columns: Column<OpnameRow>[] = [
        {
            header: 'Nomor & Sesi',
            cell: (row) => (
                <div>
                    <Link
                        href={route('stock-opnames.show', row.id)}
                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.name}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.period_start ? formatDate(row.period_start) : '-'}{' '}
                        s.d. {row.period_end ? formatDate(row.period_end) : '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Progres',
            cell: (row) => (
                <div className="w-40 space-y-1">
                    <div className="flex justify-between text-xs text-[var(--color-text-secondary)]">
                        <span>
                            {row.checked_count} / {row.items_count}
                        </span>
                        <span>{row.progress_pct}%</span>
                    </div>
                    <div className="h-2 overflow-hidden rounded-full bg-[var(--color-neutral-soft)]">
                        <div
                            className="h-full bg-[var(--color-primary)]"
                            style={{ width: `${row.progress_pct}%` }}
                        />
                    </div>
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => (
                <StatusBadge type="opname_status" value={row.status} />
            ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Stock Opname" />

            <PageHeader
                title="Stock Opname (Inventarisasi Fisik)"
                description="Kelola sesi inventarisasi fisik aset, pemindaian lapangan, rekonsiliasi selisih, dan Berita Acara."
                actions={
                    can.manage && (
                        <Button asChild>
                            <Link href={route('stock-opnames.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Buat Sesi Opname</span>
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={opnames}
                    searchPlaceholder="Cari nomor atau nama sesi..."
                    searchValue={filters.search}
                    onSearchChange={(val) => setFilter('search', val)}
                    filters={
                        <FilterSelect
                            label="Status"
                            value={filters.status}
                            onChange={(v) => setFilter('status', v)}
                            options={[
                                { value: '', label: 'Semua Status' },
                                ...options.statuses,
                            ]}
                        />
                    }
                    emptyText="Belum ada sesi stock opname."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route(
                                            'stock-opnames.show',
                                            row.id,
                                        )}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="text-sm font-medium text-[var(--color-text)]">
                                        {row.name}
                                    </div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.checked_count} / {row.items_count}{' '}
                                        ({row.progress_pct}%)
                                    </div>
                                </div>
                                <StatusBadge
                                    type="opname_status"
                                    value={row.status}
                                />
                            </div>
                        </Card>
                    )}
                />
            </Card>
        </AppLayout>
    );
}
