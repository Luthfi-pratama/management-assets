import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

interface MutationRow {
    id: number;
    number: string;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    from_label: string;
    to_label: string;
    is_cross_unit: boolean;
    status: string;
    status_label: string;
    requester_name: string | null;
    created_at: string | null;
}

interface IndexProps {
    mutations: Paginator<MutationRow>;
    filters: { search: string; status: string };
    options: { statuses: Array<{ value: string; label: string }> };
    can: { create: boolean };
}

export default function MutationsIndex({
    mutations,
    filters: initialFilters,
    options,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('mutations.index'),
        initialFilters,
    );

    const columns: Column<MutationRow>[] = [
        {
            header: 'Nomor & Aset',
            cell: (row) => (
                <div>
                    <Link
                        href={route('mutations.show', row.id)}
                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.asset_name}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.asset_code}
                    </div>
                </div>
            ),
        },
        {
            header: 'Asal → Tujuan',
            cell: (row) => (
                <div className="text-sm text-[var(--color-text)]">
                    <div>{row.from_label}</div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        → {row.to_label} (
                        {row.is_cross_unit ? 'Lintas Unit' : 'Satu Unit'})
                    </div>
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => <StatusBadge type="mutation" value={row.status} />,
        },
        {
            header: 'Pengaju',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.requester_name || '-'}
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
            <Head title="Mutasi Aset" />

            <PageHeader
                title="Mutasi Permanen Aset"
                description="Kelola pemindahan lokasi/unit aset permanen beserta persetujuan dan berita acara serah terima."
                actions={
                    can.create && (
                        <Button asChild>
                            <Link href={route('mutations.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Ajukan Mutasi</span>
                            </Link>
                        </Button>
                    )
                }
            />

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={mutations}
                    searchPlaceholder="Cari nomor mutasi atau aset..."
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
                    emptyText="Belum ada pengajuan mutasi aset."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route('mutations.show', row.id)}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="text-sm font-medium text-[var(--color-text)]">
                                        {row.asset_name}
                                    </div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.from_label} → {row.to_label}
                                    </div>
                                </div>
                                <StatusBadge
                                    type="mutation"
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
