import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Drawer } from '@/components/ui/drawer';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head } from '@inertiajs/react';
import { Download, Eye } from 'lucide-react';
import { useState } from 'react';

interface AuditRow {
    id: number;
    log_name: string | null;
    event: string | null;
    description: string;
    subject_type: string | null;
    subject_id: number | null;
    causer_name: string;
    ip: string | null;
    old: Record<string, unknown> | null;
    attributes: Record<string, unknown> | null;
    properties: Record<string, unknown>;
    created_at: string | null;
}

interface AuditLogsProps {
    logs: Paginator<AuditRow>;
    filters: {
        search: string;
        user_id: string;
        log_name: string;
        event: string;
        date_from: string;
        date_to: string;
    };
    options: {
        users: Array<{ value: string; label: string }>;
        modules: Array<{ value: string; label: string }>;
    };
    canExport: boolean;
}

export default function AuditLogsIndex({
    logs,
    filters: initialFilters,
    options,
    canExport,
}: AuditLogsProps) {
    const { filters, setFilter } = useFilters(
        route('audit-logs.index'),
        initialFilters,
    );
    const [selected, setSelected] = useState<AuditRow | null>(null);

    const columns: Column<AuditRow>[] = [
        {
            header: 'Waktu & Pengguna',
            cell: (row) => (
                <div>
                    <div className="text-xs font-medium text-[var(--color-text)]">
                        {row.created_at ? formatDateTime(row.created_at) : '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.causer_name} {row.ip ? `(${row.ip})` : ''}
                    </div>
                </div>
            ),
        },
        {
            header: 'Modul & Peristiwa',
            cell: (row) => (
                <div>
                    <span className="rounded-full bg-[var(--color-neutral-soft)] px-2 py-0.5 text-xs font-medium text-[var(--color-neutral)]">
                        {row.log_name || '-'}
                    </span>{' '}
                    <span className="text-xs text-[var(--color-text-muted)]">
                        {row.event || '-'}
                    </span>
                </div>
            ),
        },
        {
            header: 'Deskripsi',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.description}
                    </div>
                    {row.subject_type && (
                        <div className="text-xs text-[var(--color-text-muted)]">
                            {row.subject_type} #{row.subject_id}
                        </div>
                    )}
                </div>
            ),
        },
        {
            header: 'Detail',
            cell: (row) => (
                <Button
                    size="sm"
                    variant="secondary"
                    onClick={() => setSelected(row)}
                >
                    <Eye className="h-3.5 w-3.5" />
                    <span>Diff</span>
                </Button>
            ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Audit Log" />

            <PageHeader
                title="Audit Log Sistem (Read-Only)"
                description="Catatan permanen seluruh perubahan data, persetujuan, dan ekspor laporan."
                actions={
                    canExport && (
                        <div className="flex items-center gap-2">
                            <Button variant="secondary" asChild>
                                <a
                                    href={route('audit-logs.export', {
                                        ...filters,
                                        format: 'csv',
                                    })}
                                >
                                    <Download className="h-4 w-4" />
                                    <span>CSV</span>
                                </a>
                            </Button>
                            <Button asChild>
                                <a
                                    href={route('audit-logs.export', {
                                        ...filters,
                                        format: 'xlsx',
                                    })}
                                >
                                    <Download className="h-4 w-4" />
                                    <span>Excel</span>
                                </a>
                            </Button>
                        </div>
                    )
                }
            />

            <Card className="p-4">
                <DataTable
                    columns={columns}
                    paginator={logs}
                    searchPlaceholder="Cari deskripsi aktivitas..."
                    searchValue={filters.search}
                    onSearchChange={(v) => setFilter('search', v)}
                    filters={
                        <div className="flex flex-wrap items-center gap-2">
                            <FilterSelect
                                label="Pengguna"
                                value={filters.user_id}
                                onChange={(v) => setFilter('user_id', v)}
                                options={[
                                    { value: '', label: 'Semua Pengguna' },
                                    ...options.users,
                                ]}
                            />
                            <FilterSelect
                                label="Modul"
                                value={filters.log_name}
                                onChange={(v) => setFilter('log_name', v)}
                                options={[
                                    { value: '', label: 'Semua Modul' },
                                    ...options.modules,
                                ]}
                            />
                        </div>
                    }
                    emptyText="Tidak ada entri audit log yang sesuai."
                />
            </Card>

            <Drawer
                open={Boolean(selected)}
                onOpenChange={(open) => !open && setSelected(null)}
                title="Detail Audit Log"
                description={selected?.description}
            >
                {selected && (
                    <div className="space-y-4 text-xs">
                        <div className="rounded-[12px] bg-[var(--color-surface-muted)] p-3">
                            <div>
                                <strong>Pengguna:</strong>{' '}
                                {selected.causer_name}
                            </div>
                            <div>
                                <strong>Waktu:</strong>{' '}
                                {selected.created_at
                                    ? formatDateTime(selected.created_at)
                                    : '-'}
                            </div>
                            <div>
                                <strong>IP:</strong> {selected.ip || '-'}
                            </div>
                        </div>

                        {selected.old && (
                            <div>
                                <div className="mb-1 font-semibold text-[var(--color-danger)]">
                                    Sebelum (Old)
                                </div>
                                <pre className="overflow-x-auto rounded-[10px] bg-[var(--color-danger-soft)] p-3 text-[11px] text-[var(--color-danger)]">
                                    {JSON.stringify(selected.old, null, 2)}
                                </pre>
                            </div>
                        )}

                        {selected.attributes && (
                            <div>
                                <div className="mb-1 font-semibold text-[var(--color-success)]">
                                    Sesudah (Attributes)
                                </div>
                                <pre className="overflow-x-auto rounded-[10px] bg-[var(--color-success-soft)] p-3 text-[11px] text-[var(--color-success)]">
                                    {JSON.stringify(
                                        selected.attributes,
                                        null,
                                        2,
                                    )}
                                </pre>
                            </div>
                        )}
                    </div>
                )}
            </Drawer>
        </AppLayout>
    );
}
