import { DataTable, type Column } from '@/components/data/data-table';
import { FilterSelect } from '@/components/data/filter-select';
import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import { SelectField, inputClass } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { Paginator } from '@/types/models';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarCheck,
    ClipboardList,
    Download,
    Plus,
    Trash2,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

interface ScheduleRow {
    id: number;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    unit_name: string | null;
    room_name: string | null;
    technician_field_label: string | null;
    type: string;
    type_label: string;
    interval_months: number;
    next_due_on: string | null;
    days_remaining: number | null;
    urgency_bucket: 'overdue' | 'soon' | 'upcoming' | 'normal';
    planned_executor_label: string;
    vendor_name: string | null;
    is_active: boolean;
}

interface RecordRow {
    id: number;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    unit_name: string | null;
    type: string;
    type_label: string;
    performed_on: string | null;
    executor_type_label: string;
    executor_name: string;
    result: string;
    result_label: string;
    certificate_number: string | null;
    certificate_valid_until: string | null;
    next_due_on: string | null;
    cost: number;
    performer_name: string | null;
    generated_ticket_id: number | null;
    generated_ticket_number: string | null;
    certificate_download_url: string | null;
}

interface TemplateRow {
    id: number;
    subcategory_id: number;
    subcategory_name: string | null;
    name: string;
    items: Array<{ label: string; type: 'check' | 'text' | 'number' }>;
    is_active: boolean;
}

interface IndexProps {
    tab: string;
    dueItems: ScheduleRow[];
    schedules: Paginator<ScheduleRow> | null;
    records: Paginator<RecordRow> | null;
    templates: TemplateRow[];
    filters: {
        tab: string;
        search: string;
        type: string;
        unit_id: string;
        field: string;
    };
    options: {
        types: Array<{ value: string; label: string }>;
        fields: Array<{ value: string; label: string }>;
        units: Array<{ value: string; label: string }>;
        subcategories: Array<{ value: string; label: string }>;
    };
    can: {
        schedule: boolean;
        record: boolean;
        manage_templates: boolean;
    };
}

function DueBadge({ row }: { row: ScheduleRow }) {
    if (row.urgency_bucket === 'overdue') {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-[var(--color-danger-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-danger)]">
                <AlertTriangle className="h-3 w-3" />
                <span>Lewat {Math.abs(row.days_remaining ?? 0)} hari</span>
            </span>
        );
    }
    if (row.urgency_bucket === 'soon') {
        return (
            <span className="inline-flex items-center rounded-full bg-[var(--color-warning-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-warning)]">
                H-{row.days_remaining} hari
            </span>
        );
    }
    if (row.urgency_bucket === 'upcoming') {
        return (
            <span className="inline-flex items-center rounded-full bg-[var(--color-info-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-info)]">
                H-{row.days_remaining} hari
            </span>
        );
    }
    return (
        <span className="text-xs text-[var(--color-text-muted)]">
            {row.next_due_on ? formatDate(row.next_due_on) : '-'}
        </span>
    );
}

export default function MaintenanceIndex({
    tab,
    dueItems,
    schedules,
    records,
    templates,
    filters: initialFilters,
    options,
    can,
}: IndexProps) {
    const { filters, setFilter } = useFilters(
        route('maintenance.index'),
        initialFilters,
    );

    const [showTemplateForm, setShowTemplateForm] = useState(false);
    const templateForm = useForm<{
        subcategory_id: string;
        name: string;
        items: Array<{ label: string; type: 'check' | 'text' | 'number' }>;
    }>({
        subcategory_id: '',
        name: '',
        items: [{ label: 'Kondisi fisik & kebersihan alat', type: 'check' }],
    });

    const tabs = [
        {
            key: 'due',
            label: 'Jatuh Tempo',
            href: route('maintenance.index', { tab: 'due' }),
        },
        {
            key: 'schedules',
            label: 'Semua Jadwal',
            href: route('maintenance.index', { tab: 'schedules' }),
        },
        {
            key: 'records',
            label: 'Riwayat Pelaksanaan',
            href: route('maintenance.index', { tab: 'records' }),
        },
        ...(can.manage_templates
            ? [
                  {
                      key: 'templates',
                      label: 'Template Checklist',
                      href: route('maintenance.index', { tab: 'templates' }),
                  },
              ]
            : []),
    ];

    const scheduleColumns: Column<ScheduleRow>[] = [
        {
            header: 'Aset',
            cell: (row) => (
                <div>
                    <Link
                        href={route('assets.show', row.asset_id)}
                        className="text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                    >
                        {row.asset_name}
                    </Link>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.asset_code} • {row.unit_name || '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Jenis & Interval',
            cell: (row) => (
                <div>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.type_label}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        Setiap {row.interval_months} bulan •{' '}
                        {row.planned_executor_label}
                    </div>
                </div>
            ),
        },
        {
            header: 'Jatuh Tempo',
            cell: (row) => (
                <div className="space-y-1">
                    <div className="text-sm text-[var(--color-text)]">
                        {row.next_due_on ? formatDate(row.next_due_on) : '-'}
                    </div>
                    <DueBadge row={row} />
                </div>
            ),
        },
        {
            header: 'Aksi',
            cell: (row) =>
                can.record ? (
                    <Button size="sm" variant="secondary" asChild>
                        <Link
                            href={route('maintenance.records.create', {
                                schedule_id: row.id,
                            })}
                        >
                            Catat Hasil
                        </Link>
                    </Button>
                ) : null,
        },
    ];

    const recordColumns: Column<RecordRow>[] = [
        {
            header: 'Tanggal & Aset',
            cell: (row) => (
                <div>
                    <div className="text-sm font-semibold text-[var(--color-text)]">
                        {row.asset_name}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.asset_code} •{' '}
                        {row.performed_on ? formatDate(row.performed_on) : '-'}
                    </div>
                </div>
            ),
        },
        {
            header: 'Jenis & Pelaksana',
            cell: (row) => (
                <div>
                    <div className="text-sm font-medium text-[var(--color-text)]">
                        {row.type_label}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {row.executor_name} ({row.executor_type_label})
                    </div>
                </div>
            ),
        },
        {
            header: 'Hasil',
            cell: (row) => (
                <div className="space-y-1">
                    <StatusBadge type="maintenance_result" value={row.result} />
                    {row.generated_ticket_number && (
                        <div>
                            <Link
                                href={route(
                                    'tickets.show',
                                    row.generated_ticket_id!,
                                )}
                                className="text-xs font-medium text-[var(--color-accent)] hover:underline"
                            >
                                Tiket: {row.generated_ticket_number}
                            </Link>
                        </div>
                    )}
                </div>
            ),
        },
        {
            header: 'Jatuh Tempo & Biaya',
            cell: (row) => (
                <div>
                    <div className="text-sm text-[var(--color-text)]">
                        {row.next_due_on ? formatDate(row.next_due_on) : '-'}
                    </div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        {formatRupiah(row.cost)}
                    </div>
                </div>
            ),
        },
        {
            header: 'Sertifikat',
            cell: (row) =>
                row.certificate_download_url ? (
                    <Button size="sm" variant="secondary" asChild>
                        <a href={row.certificate_download_url}>
                            <Download className="h-3.5 w-3.5" />
                            <span>Unduh</span>
                        </a>
                    </Button>
                ) : (
                    <span className="text-xs text-[var(--color-text-muted)]">
                        -
                    </span>
                ),
        },
    ];

    const overdueGroup = dueItems.filter((i) => i.urgency_bucket === 'overdue');
    const soonGroup = dueItems.filter((i) => i.urgency_bucket === 'soon');
    const upcomingGroup = dueItems.filter(
        (i) => i.urgency_bucket === 'upcoming',
    );

    const handleTemplateSubmit = (e: FormEvent) => {
        e.preventDefault();
        templateForm.post(route('maintenance.templates.store'), {
            onSuccess: () => {
                setShowTemplateForm(false);
                templateForm.reset();
            },
        });
    };

    return (
        <AppLayout>
            <Head title="PM & Kalibrasi" />

            <PageHeader
                title="Pemeliharaan Preventif (PM) & Kalibrasi"
                description="Kelola jadwal pemeliharaan berkala, kalibrasi alat wajib ukur, dan arsip sertifikat."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can.record && (
                            <Button variant="secondary" asChild>
                                <Link
                                    href={route('maintenance.records.create')}
                                >
                                    <ClipboardList className="h-4 w-4" />
                                    <span>Catat Pelaksanaan</span>
                                </Link>
                            </Button>
                        )}
                        {can.schedule && (
                            <Button asChild>
                                <Link
                                    href={route('maintenance.schedules.create')}
                                >
                                    <Plus className="h-4 w-4" />
                                    <span>Atur Jadwal</span>
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="mb-4">
                <PillTabs
                    tabs={tabs}
                    activeKey={tab}
                    ariaLabel="Navigasi PM dan Kalibrasi"
                />
            </div>

            {tab === 'due' && (
                <div className="space-y-4">
                    {[
                        {
                            title: 'Lewat Jatuh Tempo',
                            items: overdueGroup,
                            variant: 'danger',
                        },
                        {
                            title: 'Jatuh Tempo ≤ 7 Hari',
                            items: soonGroup,
                            variant: 'warning',
                        },
                        {
                            title: 'Jatuh Tempo ≤ 30 Hari',
                            items: upcomingGroup,
                            variant: 'info',
                        },
                    ].map((group) => (
                        <Card key={group.title} className="p-5">
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    {group.title} ({group.items.length})
                                </h2>
                            </div>
                            {group.items.length === 0 ? (
                                <p className="text-sm text-[var(--color-text-muted)]">
                                    Tidak ada jadwal pada kelompok ini.
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    {group.items.map((item) => (
                                        <div
                                            key={item.id}
                                            className="flex flex-col justify-between gap-3 rounded-[12px] border border-[var(--color-border)] p-3.5 sm:flex-row sm:items-center"
                                        >
                                            <div>
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Link
                                                        href={route(
                                                            'assets.show',
                                                            item.asset_id,
                                                        )}
                                                        className="text-sm font-semibold text-[var(--color-text)] hover:underline"
                                                    >
                                                        {item.asset_name}
                                                    </Link>
                                                    <DueBadge row={item} />
                                                </div>
                                                <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                                                    {item.asset_code} •{' '}
                                                    {item.unit_name || '-'} •{' '}
                                                    {item.type_label} • Jatuh
                                                    tempo:{' '}
                                                    {item.next_due_on
                                                        ? formatDate(
                                                              item.next_due_on,
                                                          )
                                                        : '-'}
                                                </div>
                                            </div>
                                            {can.record && (
                                                <Button size="sm" asChild>
                                                    <Link
                                                        href={route(
                                                            'maintenance.records.create',
                                                            {
                                                                schedule_id:
                                                                    item.id,
                                                            },
                                                        )}
                                                    >
                                                        Catat Hasil
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Card>
                    ))}
                </div>
            )}

            {tab === 'schedules' && schedules && (
                <Card className="p-4">
                    <DataTable
                        columns={scheduleColumns}
                        paginator={schedules}
                        searchPlaceholder="Cari nama atau kode aset..."
                        searchValue={filters.search}
                        onSearchChange={(val) => setFilter('search', val)}
                        filters={
                            <div className="flex flex-wrap items-center gap-2">
                                <FilterSelect
                                    label="Jenis"
                                    value={filters.type}
                                    onChange={(v) => setFilter('type', v)}
                                    options={[
                                        { value: '', label: 'Semua Jenis' },
                                        ...options.types,
                                    ]}
                                />
                                <FilterSelect
                                    label="Unit"
                                    value={filters.unit_id}
                                    onChange={(v) => setFilter('unit_id', v)}
                                    options={[
                                        { value: '', label: 'Semua Unit' },
                                        ...options.units,
                                    ]}
                                />
                                <FilterSelect
                                    label="Bidang"
                                    value={filters.field}
                                    onChange={(v) => setFilter('field', v)}
                                    options={[
                                        { value: '', label: 'Semua Bidang' },
                                        ...options.fields,
                                    ]}
                                />
                            </div>
                        }
                        emptyText="Belum ada jadwal pemeliharaan atau kalibrasi."
                    />
                </Card>
            )}

            {tab === 'records' && records && (
                <Card className="p-4">
                    <DataTable
                        columns={recordColumns}
                        paginator={records}
                        searchPlaceholder="Cari aset, pelaksana, nomor sertifikat..."
                        searchValue={filters.search}
                        onSearchChange={(val) => setFilter('search', val)}
                        filters={
                            <div className="flex flex-wrap items-center gap-2">
                                <FilterSelect
                                    label="Jenis"
                                    value={filters.type}
                                    onChange={(v) => setFilter('type', v)}
                                    options={[
                                        { value: '', label: 'Semua Jenis' },
                                        ...options.types,
                                    ]}
                                />
                                <FilterSelect
                                    label="Unit"
                                    value={filters.unit_id}
                                    onChange={(v) => setFilter('unit_id', v)}
                                    options={[
                                        { value: '', label: 'Semua Unit' },
                                        ...options.units,
                                    ]}
                                />
                            </div>
                        }
                        emptyText="Belum ada riwayat pelaksanaan PM atau kalibrasi."
                    />
                </Card>
            )}

            {tab === 'templates' && (
                <div className="space-y-4">
                    <Card className="p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Template Checklist PM ({templates.length})
                            </h2>
                            {can.manage_templates && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        setShowTemplateForm((v) => !v)
                                    }
                                >
                                    <Plus className="h-4 w-4" />
                                    <span>Tambah Template</span>
                                </Button>
                            )}
                        </div>

                        {showTemplateForm && (
                            <form
                                onSubmit={handleTemplateSubmit}
                                className="mt-4 space-y-3 rounded-[12px] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4"
                            >
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <SelectField
                                        name="subcategory_id"
                                        label="Sub-kategori Aset"
                                        required
                                        value={templateForm.data.subcategory_id}
                                        onValueChange={(val) =>
                                            templateForm.setData(
                                                'subcategory_id',
                                                val,
                                            )
                                        }
                                        error={
                                            templateForm.errors.subcategory_id
                                        }
                                        options={options.subcategories}
                                    />
                                    <Field
                                        label="Nama Template"
                                        required
                                        error={templateForm.errors.name}
                                    >
                                        <input
                                            type="text"
                                            className={inputClass(
                                                Boolean(
                                                    templateForm.errors.name,
                                                ),
                                            )}
                                            value={templateForm.data.name}
                                            onChange={(e) =>
                                                templateForm.setData(
                                                    'name',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </div>

                                <div className="space-y-2">
                                    <div className="flex items-center justify-between">
                                        <span className="text-sm font-medium text-[var(--color-text)]">
                                            Item Checklist
                                        </span>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            onClick={() =>
                                                templateForm.setData('items', [
                                                    ...templateForm.data.items,
                                                    {
                                                        label: '',
                                                        type: 'check',
                                                    },
                                                ])
                                            }
                                        >
                                            + Item
                                        </Button>
                                    </div>
                                    {templateForm.data.items.map(
                                        (item, idx) => (
                                            <div
                                                key={idx}
                                                className="flex gap-2"
                                            >
                                                <input
                                                    type="text"
                                                    placeholder="Label item pemeriksaan"
                                                    className={inputClass(
                                                        false,
                                                    )}
                                                    value={item.label}
                                                    onChange={(e) => {
                                                        const next = [
                                                            ...templateForm.data
                                                                .items,
                                                        ];
                                                        next[idx] = {
                                                            ...next[idx],
                                                            label: e.target
                                                                .value,
                                                        };
                                                        templateForm.setData(
                                                            'items',
                                                            next,
                                                        );
                                                    }}
                                                />
                                                <select
                                                    className={inputClass(
                                                        false,
                                                    )}
                                                    value={item.type}
                                                    onChange={(e) => {
                                                        const next = [
                                                            ...templateForm.data
                                                                .items,
                                                        ];
                                                        next[idx] = {
                                                            ...next[idx],
                                                            type: e.target
                                                                .value as
                                                                | 'check'
                                                                | 'text'
                                                                | 'number',
                                                        };
                                                        templateForm.setData(
                                                            'items',
                                                            next,
                                                        );
                                                    }}
                                                >
                                                    <option value="check">
                                                        Ya/Tidak
                                                    </option>
                                                    <option value="text">
                                                        Teks
                                                    </option>
                                                    <option value="number">
                                                        Angka
                                                    </option>
                                                </select>
                                                {templateForm.data.items
                                                    .length > 1 && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            templateForm.setData(
                                                                'items',
                                                                templateForm.data.items.filter(
                                                                    (_, i) =>
                                                                        i !==
                                                                        idx,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4 text-[var(--color-danger)]" />
                                                    </Button>
                                                )}
                                            </div>
                                        ),
                                    )}
                                </div>

                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() =>
                                            setShowTemplateForm(false)
                                        }
                                    >
                                        Batal
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={templateForm.processing}
                                    >
                                        Simpan Template
                                    </Button>
                                </div>
                            </form>
                        )}

                        {templates.length === 0 ? (
                            <div className="mt-4">
                                <EmptyState
                                    icon={CalendarCheck}
                                    title="Belum ada template checklist"
                                    description="Tambahkan template checklist PM untuk sub-kategori aset."
                                />
                            </div>
                        ) : (
                            <div className="mt-4 space-y-2.5">
                                {templates.map((t) => (
                                    <div
                                        key={t.id}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-[12px] border border-[var(--color-border)] p-3.5"
                                    >
                                        <div>
                                            <div className="text-sm font-semibold text-[var(--color-text)]">
                                                {t.name}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {t.subcategory_name || '-'} •{' '}
                                                {t.items.length} item
                                                pemeriksaan
                                            </div>
                                        </div>
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'maintenance.templates.toggle',
                                                        t.id,
                                                    ),
                                                )
                                            }
                                        >
                                            {t.is_active
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan'}
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>
            )}
        </AppLayout>
    );
}
