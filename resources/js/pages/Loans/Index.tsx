import { DataTable, type Column } from '@/components/data/data-table';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, Plus } from 'lucide-react';

interface LoanRow {
    id: number;
    number: string;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    owner_unit_name: string | null;
    borrower_unit_name: string | null;
    borrower_room_name: string | null;
    starts_on: string | null;
    due_on: string | null;
    status: string;
    status_label: string;
    is_overdue: boolean;
}

interface IndexProps {
    loans: Paginator<LoanRow>;
    filters: { tab: string; search: string };
    can: { request: boolean };
}

export default function LoansIndex({
    loans,
    filters: initialFilters,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('loans.index'),
        initialFilters,
    );

    const tabs = [
        {
            key: 'borrowed',
            label: 'Pinjaman Unit Saya',
            href: route('loans.index', { tab: 'borrowed' }),
        },
        {
            key: 'incoming',
            label: 'Permintaan Masuk',
            href: route('loans.index', { tab: 'incoming' }),
        },
        {
            key: 'all',
            label: 'Semua Peminjaman',
            href: route('loans.index', { tab: 'all' }),
        },
    ];

    const columns: Column<LoanRow>[] = [
        {
            header: 'Nomor & Aset',
            cell: (row) => (
                <div>
                    <Link
                        href={route('loans.show', row.id)}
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
            header: 'Pemilik → Peminjam',
            cell: (row) => (
                <div className="text-sm text-[var(--color-text)]">
                    {row.owner_unit_name} → {row.borrower_unit_name} (
                    {row.borrower_room_name})
                </div>
            ),
        },
        {
            header: 'Periode Pinjam',
            cell: (row) => (
                <div className="space-y-1 text-xs text-[var(--color-text-secondary)]">
                    <div>
                        {row.starts_on ? formatDate(row.starts_on) : '-'} s.d.{' '}
                        {row.due_on ? formatDate(row.due_on) : '-'}
                    </div>
                    {row.is_overdue && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-[var(--color-danger-soft)] px-2 py-0.5 text-xs font-medium text-[var(--color-danger)]">
                            <AlertTriangle className="h-3 w-3" />
                            <span>Lewat tanggal kembali</span>
                        </span>
                    )}
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => <StatusBadge type="loan" value={row.status} />,
        },
    ];

    return (
        <AppLayout>
            <Head title="Peminjaman Aset" />

            <PageHeader
                title="Peminjaman Aset Antar Unit"
                description="Kelola peminjaman sementara antar unit tanpa mengubah kepemilikan unit aset."
                actions={
                    can.request && (
                        <Button asChild>
                            <Link href={route('loans.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Pinjam Aset</span>
                            </Link>
                        </Button>
                    )
                }
            />

            <div className="mb-4">
                <PillTabs
                    tabs={tabs}
                    activeKey={filters.tab}
                    ariaLabel="Filter tampilan peminjaman"
                />
            </div>

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={loans}
                    searchPlaceholder="Cari nomor peminjaman atau aset..."
                    searchValue={filters.search}
                    onSearchChange={(val) => setFilter('search', val)}
                    emptyText="Belum ada data peminjaman."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route('loans.show', row.id)}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="text-sm font-medium text-[var(--color-text)]">
                                        {row.asset_name}
                                    </div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.owner_unit_name} →{' '}
                                        {row.borrower_unit_name}
                                    </div>
                                </div>
                                <StatusBadge type="loan" value={row.status} />
                            </div>
                        </Card>
                    )}
                />
            </Card>
        </AppLayout>
    );
}
