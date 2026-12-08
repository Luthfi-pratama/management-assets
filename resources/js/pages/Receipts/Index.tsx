import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

interface ReceiptRow {
    id: number;
    number: string;
    bast_number: string;
    received_on: string;
    vendor_name: string;
    funding_source_code: string;
    contract_number: string | null;
    items_count: number;
    confirmed_items_count: number;
    function_test_items_count: number;
    status: string;
}

interface IndexProps {
    receipts: Paginator<ReceiptRow>;
    filters: { q: string; status: string };
    statusOptions: Array<{ value: string; label: string }>;
}

export default function ReceiptsIndex({
    receipts,
    filters: initialFilters,
    statusOptions,
}: IndexProps) {
    const { can } = useCan();
    const canManage = can('receipt.manage');

    const { filters, setFilter } = useFilters(
        route('receipts.index'),
        initialFilters,
    );

    const columns: Column<ReceiptRow>[] = [
        {
            header: 'Nomor & BAST',
            cell: (row) => (
                <div>
                    <Link
                        href={route('receipts.show', row.id)}
                        className="font-mono font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="mt-0.5 text-xs text-[var(--color-text-muted)]">
                        BAST: {row.bast_number}
                    </div>
                </div>
            ),
        },
        {
            header: 'Tanggal Terima',
            cell: (row) => (
                <span className="text-sm text-[var(--color-text)]">
                    {formatDate(row.received_on)}
                </span>
            ),
        },
        {
            header: 'Vendor & Sumber Dana',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.vendor_name}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.funding_source_code}
                        {row.contract_number ? ` • ${row.contract_number}` : ''}
                    </div>
                </div>
            ),
        },
        {
            header: 'Item',
            cell: (row) => (
                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="text-sm font-medium tabular-nums text-[var(--color-text)]">
                        {row.confirmed_items_count}/{row.items_count}{' '}
                        dikonfirmasi
                    </span>
                    {row.function_test_items_count > 0 && (
                        <StatusBadge
                            type="asset"
                            value="MEDIS"
                            label={`${row.function_test_items_count} uji fungsi`}
                            variant="warning"
                        />
                    )}
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => <StatusBadge type="receipt" value={row.status} />,
        },
    ];

    return (
        <AppLayout>
            <Head title="Penerimaan Aset" />

            <PageHeader
                title="Penerimaan Aset Baru"
                description="Pencatatan BAST pengadaan/hibah, uji fungsi alat medis, dan konfirmasi penempatan unit."
                actions={
                    canManage ? (
                        <Button variant="primary" asChild>
                            <Link href={route('receipts.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Buat Penerimaan</span>
                            </Link>
                        </Button>
                    ) : undefined
                }
            />

            <DataTable
                columns={columns}
                paginator={receipts}
                searchPlaceholder="Cari nomor penerimaan, BAST, atau kontrak..."
                searchValue={filters.q}
                onSearchChange={(val) => setFilter('q', val)}
                filters={
                    <FilterSelect
                        label="Filter Status Penerimaan"
                        value={filters.status}
                        onChange={(val) => setFilter('status', val)}
                        options={[
                            { value: 'all', label: 'Semua status' },
                            ...statusOptions,
                        ]}
                    />
                }
                emptyText="Belum ada dokumen penerimaan aset."
                mobileCardRender={(row) => (
                    <Card className="space-y-3 p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div>
                                <Link
                                    href={route('receipts.show', row.id)}
                                    className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)]"
                                >
                                    {row.number}
                                </Link>
                                <div className="text-xs text-[var(--color-text-muted)]">
                                    BAST: {row.bast_number}
                                </div>
                            </div>
                            <StatusBadge type="receipt" value={row.status} />
                        </div>

                        <div className="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <div className="text-[var(--color-text-muted)]">
                                    Vendor
                                </div>
                                <div className="font-medium text-[var(--color-text)]">
                                    {row.vendor_name}
                                </div>
                            </div>
                            <div>
                                <div className="text-[var(--color-text-muted)]">
                                    Tanggal Terima
                                </div>
                                <div className="font-medium text-[var(--color-text)]">
                                    {formatDate(row.received_on)}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center justify-between border-t border-[var(--color-border)] pt-2">
                            <span className="text-xs tabular-nums text-[var(--color-text-secondary)]">
                                {row.confirmed_items_count}/{row.items_count}{' '}
                                item dikonfirmasi
                            </span>
                            <Button variant="secondary" size="sm" asChild>
                                <Link href={route('receipts.show', row.id)}>
                                    Detail
                                </Link>
                            </Button>
                        </div>
                    </Card>
                )}
            />
        </AppLayout>
    );
}
