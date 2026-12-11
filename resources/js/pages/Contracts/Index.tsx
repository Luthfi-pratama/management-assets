import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Plus, ShieldAlert } from 'lucide-react';

interface ContractRow {
    id: number;
    number: string;
    vendor_name: string | null;
    starts_on: string | null;
    ends_on: string | null;
    scope: string;
    value: number;
    assets_count: number;
    is_active: boolean;
    state: 'active' | 'expiring' | 'expired';
}

interface ExpiringAsset {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string | null;
    warranty_ends_on: string | null;
}

interface IndexProps {
    contracts: Paginator<ContractRow>;
    expiringAssets: ExpiringAsset[];
    filters: { search: string; status: string };
    can: { manage: boolean };
}

function ContractStateBadge({ state }: { state: ContractRow['state'] }) {
    if (state === 'expiring') {
        return (
            <span className="rounded-full bg-[var(--color-warning-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-warning)]">
                Akan Berakhir
            </span>
        );
    }
    if (state === 'expired') {
        return (
            <span className="rounded-full bg-[var(--color-neutral-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-neutral)]">
                Berakhir
            </span>
        );
    }
    return (
        <span className="rounded-full bg-[var(--color-success-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-success)]">
            Aktif
        </span>
    );
}

export default function ContractsIndex({
    contracts,
    expiringAssets,
    filters: initialFilters,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('contracts.index'),
        initialFilters,
    );

    const columns: Column<ContractRow>[] = [
        {
            header: 'Nomor & Vendor',
            cell: (row) => (
                <div>
                    <Link
                        href={route('contracts.show', row.id)}
                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.vendor_name || '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Periode',
            cell: (row) => (
                <div className="text-xs text-[var(--color-text-secondary)]">
                    {row.starts_on ? formatDate(row.starts_on) : '-'} s.d.{' '}
                    {row.ends_on ? formatDate(row.ends_on) : '-'}
                </div>
            ),
        },
        {
            header: 'Aset & Nilai',
            cell: (row) => (
                <div>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.assets_count} aset
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {formatRupiah(row.value)}
                    </div>
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => <ContractStateBadge state={row.state} />,
        },
    ];

    return (
        <AppLayout>
            <Head title="Garansi & Kontrak Servis" />

            <PageHeader
                title="Garansi & Kontrak Servis Vendor"
                description="Kelola kontrak pemeliharaan/garansi vendor dan pantau masa berlaku garansi aset."
                actions={
                    can.manage && (
                        <Button asChild>
                            <Link href={route('contracts.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Tambah Kontrak</span>
                            </Link>
                        </Button>
                    )
                }
            />

            {expiringAssets.length > 0 && (
                <Card className="mb-4 border-[var(--color-warning)] bg-[var(--color-warning-soft)] p-4">
                    <div className="flex items-start gap-3">
                        <ShieldAlert className="mt-0.5 h-5 w-5 text-[var(--color-warning)]" />
                        <div className="flex-1">
                            <div className="text-sm font-semibold text-[var(--color-text)]">
                                Garansi Aset Akan Berakhir (
                                {expiringAssets.length} aset)
                            </div>
                            <div className="mt-2 flex flex-wrap gap-2">
                                {expiringAssets.slice(0, 6).map((a) => (
                                    <Link
                                        key={a.id}
                                        href={route('assets.show', a.id)}
                                        className="rounded-full bg-white px-3 py-1 text-xs font-medium text-[var(--color-text)] hover:underline"
                                    >
                                        {a.inventory_code} (s.d.{' '}
                                        {a.warranty_ends_on
                                            ? formatDate(a.warranty_ends_on)
                                            : '-'}
                                        )
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </div>
                </Card>
            )}

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={contracts}
                    searchPlaceholder="Cari nomor kontrak, vendor, atau cakupan..."
                    searchValue={filters.search}
                    onSearchChange={(val) => setFilter('search', val)}
                    filters={
                        <FilterSelect
                            label="Status"
                            value={filters.status}
                            onChange={(v) => setFilter('status', v)}
                            options={[
                                { value: '', label: 'Semua Status' },
                                { value: 'active', label: 'Aktif' },
                                { value: 'expiring', label: 'Akan Berakhir' },
                                { value: 'expired', label: 'Berakhir' },
                            ]}
                        />
                    }
                    emptyText="Belum ada kontrak servis vendor."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route('contracts.show', row.id)}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.vendor_name} • {row.assets_count}{' '}
                                        aset
                                    </div>
                                </div>
                                <ContractStateBadge state={row.state} />
                            </div>
                        </Card>
                    )}
                />
            </Card>
        </AppLayout>
    );
}
