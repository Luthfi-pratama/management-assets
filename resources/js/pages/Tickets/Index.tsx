import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, Clock, Plus } from 'lucide-react';

interface TicketRow {
    id: number;
    number: string;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    unit_name: string | null;
    urgency: string;
    urgency_label: string;
    status: string;
    status_label: string;
    technician_field: string;
    technician_field_label: string;
    assignee_name: string | null;
    reporter_name: string | null;
    response_due_at: string | null;
    resolution_due_at: string | null;
    responded_at: string | null;
    is_sla_breached: boolean;
    created_at: string | null;
}

interface IndexProps {
    tickets: Paginator<TicketRow>;
    filters: {
        tab: string;
        search: string;
        status: string;
        urgency: string;
        sla: string;
    };
    options: {
        statuses: Array<{ value: string; label: string }>;
        urgencies: Array<{ value: string; label: string }>;
    };
    can: {
        create: boolean;
        process: boolean;
    };
}

function SlaIndicator({ row }: { row: TicketRow }) {
    const isClosed = ['SELESAI', 'DITUTUP', 'DIBATALKAN'].includes(row.status);
    if (isClosed) {
        return (
            <span className="text-xs text-[var(--color-text-muted)]">
                Selesai
            </span>
        );
    }

    if (row.is_sla_breached) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-[var(--color-danger-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-danger)]">
                <AlertTriangle className="h-3 w-3" />
                <span>Lewat SLA</span>
            </span>
        );
    }

    const target =
        !row.responded_at && row.response_due_at
            ? row.response_due_at
            : row.resolution_due_at;

    return (
        <div className="flex items-center gap-1 text-xs text-[var(--color-text-secondary)]">
            <Clock className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
            <span>{target ? formatDateTime(target) : '-'}</span>
        </div>
    );
}

export default function TicketsIndex({
    tickets,
    filters: initialFilters,
    options,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('tickets.index'),
        initialFilters,
    );

    const tabs = [
        ...(can.create
            ? [
                  {
                      key: 'mine',
                      label: 'Tiket Saya',
                      href: route('tickets.index', { tab: 'mine' }),
                  },
              ]
            : []),
        ...(can.process
            ? [
                  {
                      key: 'queue',
                      label: 'Antrean Bidang',
                      href: route('tickets.index', { tab: 'queue' }),
                  },
                  {
                      key: 'assigned',
                      label: 'Dikerjakan Saya',
                      href: route('tickets.index', { tab: 'assigned' }),
                  },
              ]
            : []),
        {
            key: 'all',
            label: 'Semua Tiket',
            href: route('tickets.index', { tab: 'all' }),
        },
    ];

    const columns: Column<TicketRow>[] = [
        {
            header: 'Nomor & Aset',
            cell: (row) => (
                <div>
                    <Link
                        href={route('tickets.show', row.id)}
                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.number}
                    </Link>
                    <div className="mt-0.5 text-sm font-medium text-[var(--color-text)]">
                        {row.asset_name || '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.asset_code || '-'} • {row.unit_name || '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Urgensi',
            cell: (row) => <StatusBadge type="urgency" value={row.urgency} />,
        },
        {
            header: 'Status',
            cell: (row) => <StatusBadge type="ticket" value={row.status} />,
        },
        {
            header: 'SLA',
            cell: (row) => <SlaIndicator row={row} />,
        },
        {
            header: 'Teknisi',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.assignee_name || 'Belum ditugaskan'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.technician_field_label}
                    </div>
                </div>
            ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Tiket Kerusakan" />

            <PageHeader
                title="Tiket Kerusakan & Perbaikan"
                description="Pantau laporan kerusakan alat, antrean teknisi sesuai bidang, dan kepatuhan SLA."
                actions={
                    can.create && (
                        <Button asChild>
                            <Link href={route('tickets.create')}>
                                <Plus className="h-4 w-4" />
                                <span>Laporkan Kerusakan</span>
                            </Link>
                        </Button>
                    )
                }
            />

            <div className="mb-4">
                <PillTabs
                    tabs={tabs}
                    activeKey={filters.tab}
                    ariaLabel="Filter tampilan tiket"
                />
            </div>

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={tickets}
                    searchPlaceholder="Cari nomor tiket, aset, kode inventaris..."
                    searchValue={filters.search}
                    onSearchChange={(val) => setFilter('search', val)}
                    filters={
                        <div className="flex flex-wrap items-center gap-2">
                            <FilterSelect
                                label="Status"
                                value={filters.status}
                                onChange={(v) => setFilter('status', v)}
                                options={[
                                    { value: '', label: 'Semua Status' },
                                    ...options.statuses,
                                ]}
                            />
                            <FilterSelect
                                label="Urgensi"
                                value={filters.urgency}
                                onChange={(v) => setFilter('urgency', v)}
                                options={[
                                    { value: '', label: 'Semua Urgensi' },
                                    ...options.urgencies,
                                ]}
                            />
                            <FilterSelect
                                label="SLA"
                                value={filters.sla}
                                onChange={(v) => setFilter('sla', v)}
                                options={[
                                    { value: '', label: 'Semua SLA' },
                                    { value: 'breached', label: 'Lewat SLA' },
                                ]}
                            />
                            {(filters.search ||
                                filters.status ||
                                filters.urgency ||
                                filters.sla) && (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        router.get(
                                            route('tickets.index', {
                                                tab: filters.tab,
                                            }),
                                        )
                                    }
                                >
                                    Reset
                                </Button>
                            )}
                        </div>
                    }
                    emptyText="Belum ada tiket kerusakan yang sesuai filter."
                    mobileCardRender={(row) => (
                        <Card className="p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route('tickets.show', row.id)}
                                        className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                    <div className="mt-0.5 text-sm font-medium text-[var(--color-text)]">
                                        {row.asset_name}
                                    </div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {row.asset_code} • {row.unit_name}
                                    </div>
                                </div>
                                <StatusBadge
                                    type="urgency"
                                    value={row.urgency}
                                />
                            </div>
                            <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--color-border)] pt-3">
                                <StatusBadge type="ticket" value={row.status} />
                                <SlaIndicator row={row} />
                            </div>
                        </Card>
                    )}
                />
            </Card>
        </AppLayout>
    );
}
