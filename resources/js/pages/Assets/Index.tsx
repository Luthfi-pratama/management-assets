import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { FileSpreadsheet, Plus, Printer, QrCode } from 'lucide-react';
import { useMemo, useState } from 'react';

interface AssetRow {
    id: number;
    inventory_code: string;
    name: string;
    model: string;
    serial_number: string | null;
    brand_name: string | null;
    category_name: string | null;
    subcategory_name: string | null;
    unit_name: string | null;
    room_name: string | null;
    status: string;
    condition: string;
    compliance_flags: string[];
    is_extracomptable: boolean;
    is_cancelled: boolean;
    acquisition_value: number | null;
}

interface FilterOption {
    value: string;
    label: string;
    category_id?: string;
}

interface IndexProps {
    assets: Paginator<AssetRow>;
    filters: {
        q: string;
        status: string;
        condition: string;
        unit_id: string;
        category_id: string;
        subcategory_id: string;
        compliance: string;
        cancelled: string;
    };
    canViewValue: boolean;
    options: {
        statuses: FilterOption[];
        conditions: FilterOption[];
        units: FilterOption[];
        categories: FilterOption[];
        subcategories: FilterOption[];
    };
}

export default function AssetsIndex({
    assets,
    filters: initialFilters,
    canViewValue,
    options,
}: IndexProps) {
    const { can } = useCan();
    const canCreate = can('asset.create');
    const canImport = can('asset.import');
    const canPrintLabel = can('asset.label_print');

    const { filters, setFilter } = useFilters(
        route('assets.index'),
        initialFilters,
    );

    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const visibleIds = useMemo(
        () => assets.data.map((item) => item.id),
        [assets.data],
    );

    const allVisibleSelected =
        visibleIds.length > 0 &&
        visibleIds.every((id) => selectedIds.includes(id));

    const toggleSelectAll = (checked: boolean) => {
        if (checked) {
            setSelectedIds((prev) =>
                Array.from(new Set([...prev, ...visibleIds])),
            );
        } else {
            setSelectedIds((prev) =>
                prev.filter((id) => !visibleIds.includes(id)),
            );
        }
    };

    const toggleSelectOne = (id: number, checked: boolean) => {
        setSelectedIds((prev) =>
            checked ? [...prev, id] : prev.filter((item) => item !== id),
        );
    };

    const filteredSubcategories = useMemo(() => {
        if (filters.category_id === 'all') {
            return options.subcategories;
        }
        return options.subcategories.filter(
            (sub) => sub.category_id === filters.category_id,
        );
    }, [filters.category_id, options.subcategories]);

    const columns: Column<AssetRow>[] = [
        ...(canPrintLabel
            ? [
                  {
                      header: '',
                      className: 'w-10',
                      cell: (row: AssetRow) => (
                          <input
                              type="checkbox"
                              aria-label={`Pilih ${row.name}`}
                              checked={selectedIds.includes(row.id)}
                              onChange={(e) =>
                                  toggleSelectOne(row.id, e.target.checked)
                              }
                              className="h-4 w-4 rounded border-[var(--color-border-strong)] text-[var(--color-accent)] focus:ring-[var(--color-accent-soft)]"
                          />
                      ),
                  },
              ]
            : []),
        {
            header: 'Aset',
            cell: (row) => (
                <div>
                    <Link
                        href={route('assets.show', row.id)}
                        className="font-medium text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.name}
                    </Link>
                    <div className="mt-0.5 font-mono text-xs text-[var(--color-text-muted)]">
                        {row.inventory_code}
                        {row.serial_number ? ` • SN: ${row.serial_number}` : ''}
                    </div>
                </div>
            ),
        },
        {
            header: 'Kategori',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.subcategory_name || '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.category_name || '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Unit / Ruangan',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.room_name || '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.unit_name || '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Status',
            cell: (row) => (
                <div className="flex flex-wrap gap-1.5">
                    <StatusBadge type="asset" value={row.status} />
                    {row.is_cancelled && (
                        <StatusBadge
                            type="asset"
                            value="CANCELLED"
                            label="Draf Dibatalkan"
                            variant="danger"
                        />
                    )}
                </div>
            ),
        },
        {
            header: 'Kondisi & Penanda',
            cell: (row) => (
                <div className="flex flex-wrap gap-1.5">
                    <StatusBadge type="condition" value={row.condition} />
                    {row.compliance_flags.map((flag) => (
                        <StatusBadge
                            key={flag}
                            type="compliance"
                            value={flag}
                        />
                    ))}
                    {row.is_extracomptable && (
                        <StatusBadge
                            type="asset"
                            value="EKSTRAKOMPTABEL"
                            label="Ekstrakomptabel"
                            variant="neutral"
                        />
                    )}
                </div>
            ),
        },
        ...(canViewValue
            ? [
                  {
                      header: 'Nilai Perolehan',
                      className: 'text-right',
                      cell: (row: AssetRow) => (
                          <span className="font-medium tabular-nums text-[var(--color-text)]">
                              {formatRupiah(row.acquisition_value)}
                          </span>
                      ),
                  },
              ]
            : []),
    ];

    const printUrl = `${route('assets.labels.index')}?ids=${selectedIds.join(',')}`;

    return (
        <AppLayout>
            <Head title="Daftar Aset" />

            <PageHeader
                title="Daftar Aset"
                description="Inventaris seluruh peralatan medis, non-medis, dan fasilitas rumah sakit."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('scan.index')}>
                                <QrCode className="h-4 w-4" />
                                <span>Scan QR</span>
                            </Link>
                        </Button>
                        {canImport && (
                            <Button variant="secondary" asChild>
                                <Link href={route('assets.import.index')}>
                                    <FileSpreadsheet className="h-4 w-4" />
                                    <span>Impor Excel</span>
                                </Link>
                            </Button>
                        )}
                        {canCreate && (
                            <Button variant="primary" asChild>
                                <Link href={route('assets.create')}>
                                    <Plus className="h-4 w-4" />
                                    <span>Tambah Aset</span>
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            />

            {canPrintLabel && selectedIds.length > 0 && (
                <Card className="mb-4 flex flex-col items-start justify-between gap-3 bg-[var(--color-surface-muted)] p-4 sm:flex-row sm:items-center">
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        <span className="font-semibold tabular-nums text-[var(--color-accent)]">
                            {selectedIds.length}
                        </span>{' '}
                        aset dipilih untuk cetak label QR.
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setSelectedIds([])}
                        >
                            Kosongkan Pilihan
                        </Button>
                        <Button variant="primary" size="sm" asChild>
                            <Link href={printUrl}>
                                <Printer className="h-4 w-4" />
                                <span>Cetak Label ({selectedIds.length})</span>
                            </Link>
                        </Button>
                    </div>
                </Card>
            )}

            <DataTable
                columns={columns}
                paginator={assets}
                searchPlaceholder="Cari nama, kode, atau nomor seri..."
                searchValue={filters.q}
                onSearchChange={(val) => setFilter('q', val)}
                filters={
                    <div className="flex flex-wrap items-center gap-2">
                        {canPrintLabel && visibleIds.length > 0 && (
                            <label className="inline-flex h-9 cursor-pointer items-center gap-2 rounded-full border border-[var(--color-border)] bg-white px-3 text-xs font-medium text-[var(--color-text-secondary)]">
                                <input
                                    type="checkbox"
                                    checked={allVisibleSelected}
                                    onChange={(e) =>
                                        toggleSelectAll(e.target.checked)
                                    }
                                    className="h-3.5 w-3.5 rounded border-[var(--color-border-strong)] text-[var(--color-accent)]"
                                />
                                <span>Pilih halaman</span>
                            </label>
                        )}
                        <FilterSelect
                            label="Filter Status"
                            value={filters.status}
                            onChange={(v) => setFilter('status', v)}
                            options={[
                                { value: 'all', label: 'Semua status' },
                                ...options.statuses,
                            ]}
                        />
                        <FilterSelect
                            label="Filter Kondisi"
                            value={filters.condition}
                            onChange={(v) => setFilter('condition', v)}
                            options={[
                                { value: 'all', label: 'Semua kondisi' },
                                ...options.conditions,
                            ]}
                        />
                        {options.units.length > 1 && (
                            <FilterSelect
                                label="Filter Unit"
                                value={filters.unit_id}
                                onChange={(v) => setFilter('unit_id', v)}
                                options={[
                                    { value: 'all', label: 'Semua unit' },
                                    ...options.units,
                                ]}
                            />
                        )}
                        <FilterSelect
                            label="Filter Kategori"
                            value={filters.category_id}
                            onChange={(v) => {
                                setFilter('category_id', v);
                                setFilter('subcategory_id', 'all');
                            }}
                            options={[
                                { value: 'all', label: 'Semua kategori' },
                                ...options.categories,
                            ]}
                        />
                        <FilterSelect
                            label="Filter Sub-kategori"
                            value={filters.subcategory_id}
                            onChange={(v) => setFilter('subcategory_id', v)}
                            options={[
                                { value: 'all', label: 'Semua sub-kategori' },
                                ...filteredSubcategories,
                            ]}
                        />
                        <FilterSelect
                            label="Filter Kepatuhan"
                            value={filters.compliance || 'all'}
                            onChange={(v) => setFilter('compliance', v)}
                            options={[
                                { value: 'all', label: 'Semua kepatuhan' },
                                {
                                    value: 'KALIBRASI_KEDALUWARSA',
                                    label: 'Kalibrasi Kedaluwarsa',
                                },
                                {
                                    value: 'PERLU_KALIBRASI',
                                    label: 'Perlu Kalibrasi',
                                },
                                {
                                    value: 'PERLU_SERVIS',
                                    label: 'Perlu Servis (PM)',
                                },
                                {
                                    value: 'GARANSI_HAMPIR_HABIS',
                                    label: 'Garansi Hampir Habis',
                                },
                            ]}
                        />
                    </div>
                }
                emptyText="Belum ada aset yang sesuai dengan filter."
                mobileCardRender={(row) => (
                    <Card className="space-y-3 p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div className="flex items-start gap-2.5">
                                {canPrintLabel && (
                                    <input
                                        type="checkbox"
                                        aria-label={`Pilih ${row.name}`}
                                        checked={selectedIds.includes(row.id)}
                                        onChange={(e) =>
                                            toggleSelectOne(
                                                row.id,
                                                e.target.checked,
                                            )
                                        }
                                        className="mt-1 h-4 w-4 rounded border-[var(--color-border-strong)] text-[var(--color-accent)]"
                                    />
                                )}
                                <div>
                                    <Link
                                        href={route('assets.show', row.id)}
                                        className="text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)]"
                                    >
                                        {row.name}
                                    </Link>
                                    <div className="font-mono text-xs text-[var(--color-text-muted)]">
                                        {row.inventory_code}
                                    </div>
                                </div>
                            </div>
                            <StatusBadge type="asset" value={row.status} />
                        </div>

                        <div className="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <div className="text-[var(--color-text-muted)]">
                                    Unit / Ruangan
                                </div>
                                <div className="font-medium text-[var(--color-text)]">
                                    {row.room_name} ({row.unit_name})
                                </div>
                            </div>
                            <div>
                                <div className="text-[var(--color-text-muted)]">
                                    Kondisi
                                </div>
                                <div className="mt-0.5">
                                    <StatusBadge
                                        type="condition"
                                        value={row.condition}
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center justify-between border-t border-[var(--color-border)] pt-2">
                            {canViewValue ? (
                                <span className="text-xs font-semibold tabular-nums text-[var(--color-text)]">
                                    {formatRupiah(row.acquisition_value)}
                                </span>
                            ) : (
                                <span className="text-xs text-[var(--color-text-muted)]">
                                    {row.subcategory_name}
                                </span>
                            )}
                            <Button variant="secondary" size="sm" asChild>
                                <Link href={route('assets.show', row.id)}>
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
