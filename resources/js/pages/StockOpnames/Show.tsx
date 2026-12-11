import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { StatCard } from '@/components/display/stat-card';
import { StatusBadge } from '@/components/display/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    MapPin,
    Play,
    QrCode,
    Stamp,
} from 'lucide-react';
import { useState } from 'react';

interface OpnameItemRow {
    id: number;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    unit_name: string | null;
    expected_room_name: string | null;
    found_room_name: string | null;
    result: string;
    result_label: string;
    condition_found: string | null;
    condition_found_label: string | null;
    label_ok: boolean;
    checker_name: string | null;
    follow_up: string;
    follow_up_label: string;
    follow_up_ref: string | null;
}

interface ShowProps {
    opname: {
        id: number;
        number: string;
        name: string;
        period_start: string | null;
        period_end: string | null;
        status: string;
        status_label: string;
        creator_name: string | null;
        closer_name: string | null;
        closed_at: string | null;
        signer_name: string | null;
        signed_at: string | null;
    };
    summary: {
        total: number;
        belum_dicek: number;
        sesuai: number;
        lokasi_lain: number;
        tidak_ditemukan: number;
        findings: number;
    };
    items: OpnameItemRow[];
    findings: Array<{
        id: number;
        room_name: string | null;
        description: string;
        creator_name: string | null;
    }>;
    filters: { result: string };
    options: {
        results: Array<{ value: string; label: string }>;
        follow_ups: Array<{ value: string; label: string }>;
    };
    can: {
        start: boolean;
        check: boolean;
        reconcile: boolean;
        follow_up: boolean;
        close: boolean;
        sign: boolean;
    };
}

export default function StockOpnamesShow({
    opname,
    summary,
    items,
    findings,
    filters,
    options,
    can,
}: ShowProps) {
    const [reconcileOpen, setReconcileOpen] = useState(false);
    const [closeOpen, setCloseOpen] = useState(false);

    return (
        <AppLayout>
            <Head title={`Stock Opname ${opname.number}`} />

            <PageHeader
                title={opname.number}
                description={`${opname.name} • ${opname.period_start ? formatDate(opname.period_start) : '-'} s.d. ${opname.period_end ? formatDate(opname.period_end) : '-'}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('stock-opnames.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Sesi</span>
                            </Link>
                        </Button>
                        <Button variant="secondary" asChild>
                            <a
                                href={route(
                                    'stock-opnames.berita-acara',
                                    opname.id,
                                )}
                            >
                                <Download className="h-4 w-4" />
                                <span>BA PDF</span>
                            </a>
                        </Button>
                        <Button variant="secondary" asChild>
                            <a href={route('stock-opnames.export', opname.id)}>
                                <FileSpreadsheet className="h-4 w-4" />
                                <span>Excel</span>
                            </a>
                        </Button>
                        {can.start && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('stock-opnames.start', opname.id),
                                    )
                                }
                            >
                                <Play className="h-4 w-4" />
                                <span>Mulai Sesi</span>
                            </Button>
                        )}
                        {can.check && (
                            <Button asChild>
                                <Link
                                    href={route(
                                        'stock-opnames.scan',
                                        opname.id,
                                    )}
                                >
                                    <QrCode className="h-4 w-4" />
                                    <span>Mode Pindai</span>
                                </Link>
                            </Button>
                        )}
                        {can.reconcile && (
                            <Button
                                variant="secondary"
                                onClick={() => setReconcileOpen(true)}
                            >
                                <span>Mulai Rekonsiliasi</span>
                            </Button>
                        )}
                        {can.close && (
                            <Button onClick={() => setCloseOpen(true)}>
                                <CheckCircle2 className="h-4 w-4" />
                                <span>Tutup Sesi</span>
                            </Button>
                        )}
                        {can.sign && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('stock-opnames.sign', opname.id),
                                    )
                                }
                            >
                                <Stamp className="h-4 w-4" />
                                <span>Tandatangani BA</span>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="mb-4 flex flex-wrap items-center gap-2">
                <StatusBadge type="opname_status" value={opname.status} />
                {opname.signer_name && (
                    <span className="rounded-full bg-[var(--color-success-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-success)]">
                        Ditandatangani oleh {opname.signer_name}
                    </span>
                )}
            </div>

            <div className="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard
                    icon={CheckCircle2}
                    label="Sesuai"
                    value={String(summary.sesuai)}
                    caption={`dari ${summary.total} aset`}
                />
                <StatCard
                    icon={MapPin}
                    label="Lokasi Lain"
                    value={String(summary.lokasi_lain)}
                />
                <StatCard
                    icon={AlertTriangle}
                    label="Tidak Ditemukan"
                    value={String(summary.tidak_ditemukan)}
                />
                <StatCard
                    icon={QrCode}
                    label="Temuan Baru"
                    value={String(summary.findings)}
                />
            </div>

            <Card className="mb-6 p-5">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Daftar Aset Opname ({items.length})
                    </h2>
                    <FilterSelect
                        label="Filter Hasil"
                        value={filters.result}
                        onChange={(v) =>
                            router.get(
                                route('stock-opnames.show', opname.id),
                                { result: v },
                                { preserveState: true },
                            )
                        }
                        options={[
                            { value: '', label: 'Semua Hasil' },
                            ...options.results,
                        ]}
                    />
                </div>

                <div className="space-y-2.5">
                    {items.map((item) => {
                        const needsFollowUp =
                            item.result !== 'SESUAI' || !item.label_ok;
                        return (
                            <div
                                key={item.id}
                                className="flex flex-col justify-between gap-3 rounded-[12px] border border-[var(--color-border)] p-3.5 lg:flex-row lg:items-center"
                            >
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Link
                                            href={route(
                                                'assets.show',
                                                item.asset_id,
                                            )}
                                            className="font-mono text-sm font-semibold text-[var(--color-text)] hover:underline"
                                        >
                                            {item.asset_code}
                                        </Link>
                                        <span className="text-sm font-medium text-[var(--color-text)]">
                                            {item.asset_name}
                                        </span>
                                        <StatusBadge
                                            type="opname_result"
                                            value={item.result}
                                        />
                                        {!item.label_ok && (
                                            <span className="rounded-full bg-[var(--color-warning-soft)] px-2 py-0.5 text-xs text-[var(--color-warning)]">
                                                Label Rusak
                                            </span>
                                        )}
                                    </div>
                                    <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                                        Sistem: {item.expected_room_name || '-'}
                                        {item.found_room_name
                                            ? ` • Ditemukan: ${item.found_room_name}`
                                            : ''}
                                        {item.follow_up_ref
                                            ? ` • Ref: ${item.follow_up_ref}`
                                            : ''}
                                    </div>
                                </div>

                                {can.follow_up && needsFollowUp && (
                                    <div className="w-full lg:w-64">
                                        <FilterSelect
                                            label="Tindak Lanjut"
                                            value={item.follow_up}
                                            onChange={(val) =>
                                                router.post(
                                                    route(
                                                        'stock-opnames.items.follow-up',
                                                        [opname.id, item.id],
                                                    ),
                                                    {
                                                        follow_up: val,
                                                        update_condition: true,
                                                    },
                                                )
                                            }
                                            options={options.follow_ups}
                                        />
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </Card>

            {findings.length > 0 && (
                <Card className="p-5">
                    <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                        Temuan Aset Tanpa Label ({findings.length})
                    </h2>
                    <div className="space-y-2">
                        {findings.map((f) => (
                            <div
                                key={f.id}
                                className="rounded-[12px] border border-[var(--color-border)] p-3 text-sm"
                            >
                                <div className="font-semibold text-[var(--color-text)]">
                                    {f.room_name || '-'}
                                </div>
                                <div className="text-[var(--color-text-secondary)]">
                                    {f.description}
                                </div>
                            </div>
                        ))}
                    </div>
                </Card>
            )}

            <ConfirmDialog
                open={reconcileOpen}
                onOpenChange={setReconcileOpen}
                title="Masuk Tahap Rekonsiliasi?"
                description="Semua aset yang masih berstatus Belum Dicek akan otomatis ditandai sebagai Tidak Ditemukan."
                confirmText="Ya, Rekonsiliasi"
                onConfirm={() =>
                    router.post(
                        route('stock-opnames.reconcile', opname.id),
                        {},
                        { onFinish: () => setReconcileOpen(false) },
                    )
                }
            />

            <ConfirmDialog
                open={closeOpen}
                onOpenChange={setCloseOpen}
                title="Tutup Sesi Stock Opname?"
                description="Setelah ditutup, data opname bersifat permanen dan siap ditandatangani."
                confirmText="Ya, Tutup Sesi"
                onConfirm={() =>
                    router.post(
                        route('stock-opnames.close', opname.id),
                        {},
                        { onFinish: () => setCloseOpen(false) },
                    )
                }
            />
        </AppLayout>
    );
}
