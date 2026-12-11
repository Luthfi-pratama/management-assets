import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

interface DisposalRow {
    id: number;
    number: string;
    reason_type: string;
    reason_type_label: string;
    status: string;
    status_label: string;
    items_count: number;
    total_value: number;
    proposer_name: string | null;
    sk_number: string | null;
    finalized_at: string | null;
    created_at: string | null;
}

interface IndexProps {
    disposals: Paginator<DisposalRow>;
    filters: { search: string; status: string };
    options: { statuses: Array<{ value: string; label: string }> };
    can: { propose: boolean };
}

export default function DisposalsIndex({
    disposals,
    filters: initialFilters,
    options,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('disposals.index'),
        initialFilters,
    );

    const columns: Column<DisposalRow>[] = [
        {
            header: 'Nomor & Kategori',
            cell: (row) => (
                <div>
                    <Link
                        href={route('disposals.show', row.id)}
                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.reason_type_label}
                    </div>
                </div>
            ),
        },
        {
            header: 'Jumlah & Nilai',
            cell: (row) => (
                <div>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.items_count} aset
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {formatRupiah(row.total_value)}
                    </div>
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => (
                <div className="space-y-1">
                    <StatusBadge type="disposal" value={row.status} />
                    {row.sk_number && (
                        <div className="text-xs text-[var(--color-text-muted)]">
                            SK: {row.sk_number}
                        </div>
                    )}
                </div>
            ),
        },
        {
            header: 'Pengusul',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.proposer_name || '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.created_at ? formatDateTime(row.created_at) : '-'}
                    </div>
                </div>
            ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Penghapusan Aset" />

            <PageHeader
                title="Usulan Penghapusan Aset"
                description="Kelola usulan penghapusan aset, rekomendasi teknis, persetujuan berjenjang, dan pencatatan SK."
                actions={
                    can.propose && (
                        <Button asChild>
                            <Link href={route('disposals.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Buat Usulan Hapus</span>
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={disposals}
                    searchPlaceholder="Cari nomor usulan atau nomor SK..."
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
                    emptyText="Belum ada usulan penghapusan aset."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route('disposals.show', row.id)}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.items_count} aset •{' '}
                                        {formatRupiah(row.total_value)}
                                    </div>
                                </div>
                                <StatusBadge
                                    type="disposal"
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
