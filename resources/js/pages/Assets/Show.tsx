import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Timeline, type TimelineItem } from '@/components/display/timeline';
import { FileDropzone } from '@/components/form/file-dropzone';
import { SelectField, TextareaField } from '@/components/form/inputs';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Drawer } from '@/components/ui/drawer';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Activity,
    ArrowLeft,
    ArrowLeftRight,
    CheckCircle2,
    Download,
    ExternalLink,
    FileText,
    Pencil,
    Printer,
    Upload,
    Wrench,
    XCircle,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

interface StatusHistoryItem {
    id: number;
    from_status: string | null;
    to_status: string;
    from_label: string | null;
    to_label: string;
    to_condition: string | null;
    reason: string;
    changed_by: string;
    created_at: string;
}

interface LocationHistoryItem {
    id: number;
    room_name: string | null;
    unit_name: string | null;
    started_at: string;
    ended_at: string | null;
}

interface AttachmentItem {
    id: number;
    category: string;
    category_label: string;
    original_name: string;
    mime: string;
    size: number;
    uploaded_by: string | null;
    created_at: string;
    download_url: string;
}

interface AssetDetail {
    id: number;
    inventory_code: string;
    name: string;
    model: string;
    serial_number: string | null;
    category_name: string | null;
    category_code: string | null;
    subcategory_name: string | null;
    bmd_code: string | null;
    brand_name: string | null;
    building_name: string | null;
    floor_name: string | null;
    room_name: string | null;
    unit_name: string | null;
    acquisition_date: string | null;
    acquisition_value: number | null;
    residual_value: number | null;
    book_value?: number | null;
    accumulated_depreciation?: number | null;
    useful_life_months: number;
    funding_source_name: string | null;
    contract_number: string | null;
    vendor_name: string | null;
    vendor_phone: string | null;
    warranty_starts_on: string | null;
    warranty_ends_on: string | null;
    permit_number: string | null;
    risk_class: string | null;
    requires_calibration: boolean;
    manufacture_year: number | null;
    parent_asset: { id: number; inventory_code: string; name: string } | null;
    child_assets: Array<{
        id: number;
        inventory_code: string;
        name: string;
        status: string;
        room_name: string | null;
    }>;
    status: string;
    condition: string;
    compliance_flags: string[];
    is_extracomptable: boolean;
    requires_function_test: boolean;
    is_cancelled: boolean;
    cancelled_at: string | null;
    cancelled_reason: string | null;
    photo_url: string | null;
    created_by_name: string | null;
    created_at: string | null;
    qr_url: string;
    qr_svg: string;
    label_prints_count: number;
    status_histories: StatusHistoryItem[];
    location_histories: LocationHistoryItem[];
    attachments: AttachmentItem[];
    receipts: Array<{
        id: number;
        number: string;
        bast_number: string;
        received_on: string | null;
        status: string;
        function_test_result: string | null;
        confirmed_at: string | null;
    }>;
    tickets: Array<{
        id: number;
        number: string;
        urgency: string;
        status: string;
        symptom: string;
        reporter_name: string | null;
        assignee_name: string | null;
        cost: number;
        is_sla_breached: boolean;
        created_at: string | null;
    }>;
    maintenance_schedules: Array<{
        id: number;
        type: string;
        type_label: string;
        interval_months: number;
        next_due_on: string | null;
        planned_executor_label: string;
        is_active: boolean;
    }>;
    maintenance_records: Array<{
        id: number;
        type: string;
        type_label: string;
        performed_on: string | null;
        executor_name: string;
        result: string;
        result_label: string;
        certificate_number: string | null;
        certificate_valid_until: string | null;
        next_due_on: string | null;
        certificate_download_url: string | null;
    }>;
    loans: Array<{
        id: number;
        number: string;
        owner_unit_name: string | null;
        borrower_unit_name: string | null;
        starts_on: string | null;
        due_on: string | null;
        status: string;
    }>;
    disposal_sk: {
        disposal_id: number;
        number: string;
        sk_number: string | null;
        sk_date: string | null;
        follow_up_type_label: string | null;
    } | null;
    active_opname: {
        opname_id: number;
        opname_number: string;
        room_id: number;
        condition: string;
        result: string;
    } | null;
    service_contracts?: Array<{
        id: number;
        number: string;
        vendor_name: string | null;
        starts_on: string | null;
        ends_on: string | null;
        is_active: boolean;
    }>;
}

interface ShowProps {
    asset: AssetDetail;
    canViewValue: boolean;
    can: {
        update: boolean;
        validate: boolean;
        cancel: boolean;
        print_label: boolean;
        upload_attachment: boolean;
        update_technical: boolean;
        report_ticket?: boolean;
    };
    attachmentCategories: Array<{ value: string; label: string }>;
    cancelReasons: string[];
    technicalTransitions: Array<{ value: string; label: string }>;
}

type TabKey =
    'status' | 'location' | 'documents' | 'service' | 'calibration' | 'loans';

function ProfileRow({
    label,
    value,
}: {
    label: string;
    value: React.ReactNode;
}) {
    return (
        <div className="flex flex-col justify-between gap-1 border-b border-[var(--color-border)] py-2.5 last:border-b-0 sm:flex-row sm:items-center">
            <dt className="text-xs text-[var(--color-text-muted)]">{label}</dt>
            <dd className="text-sm font-medium text-[var(--color-text)] sm:text-right">
                {value || '-'}
            </dd>
        </div>
    );
}

export default function AssetsShow({
    asset,
    canViewValue,
    can,
    attachmentCategories,
    cancelReasons,
    technicalTransitions,
}: ShowProps) {
    const [activeTab, setActiveTab] = useState<TabKey>('status');
    const [validateOpen, setValidateOpen] = useState(false);
    const [cancelOpen, setCancelOpen] = useState(false);
    const [techDrawerOpen, setTechDrawerOpen] = useState(false);
    const [validating, setValidating] = useState(false);

    const attachmentForm = useForm<{ category: string; file: File | null }>({
        category: attachmentCategories[0]?.value ?? 'LAINNYA',
        file: null,
    });

    const techForm = useForm<{
        status: string;
        condition: string;
        reason: string;
    }>({
        status: technicalTransitions[0]?.value ?? asset.status,
        condition: asset.condition,
        reason: '',
    });

    const handleValidateConfirm = () => {
        setValidating(true);
        router.post(
            route('assets.validate', asset.id),
            {},
            {
                onFinish: () => {
                    setValidating(false);
                    setValidateOpen(false);
                },
            },
        );
    };

    const handleCancelConfirm = (reason: string) => {
        return new Promise<void>((resolve, reject) => {
            router.post(
                route('assets.cancel', asset.id),
                { reason },
                {
                    onSuccess: () => resolve(),
                    onError: () => reject(),
                },
            );
        });
    };

    const handleAttachmentSubmit = (e: FormEvent) => {
        e.preventDefault();
        attachmentForm.post(route('assets.attachments.store', asset.id), {
            forceFormData: true,
            onSuccess: () => {
                attachmentForm.reset('file');
            },
        });
    };

    const handleTechnicalSubmit = (e: FormEvent) => {
        e.preventDefault();
        techForm.post(route('assets.technical-status', asset.id), {
            onSuccess: () => {
                setTechDrawerOpen(false);
                techForm.reset('reason');
            },
        });
    };

    const statusTimeline: TimelineItem[] = asset.status_histories.map(
        (item) => ({
            title: item.from_label
                ? `${item.from_label} → ${item.to_label}`
                : `Status awal: ${item.to_label}`,
            at: formatDateTime(item.created_at),
            by: item.changed_by,
            variant:
                item.to_status === 'SIAP_PAKAI'
                    ? 'success'
                    : item.to_status === 'TIDAK_LAIK_PAKAI'
                      ? 'danger'
                      : item.to_status === 'DALAM_PERBAIKAN'
                        ? 'warning'
                        : 'neutral',
            description: `${item.reason}${item.to_condition ? ` (Kondisi: ${item.to_condition})` : ''}`,
        }),
    );

    const locationTimeline: TimelineItem[] = asset.location_histories.map(
        (item) => ({
            title: `${item.room_name || '-'} — ${item.unit_name || '-'}`,
            at: item.ended_at
                ? `${formatDateTime(item.started_at)} s.d. ${formatDateTime(item.ended_at)}`
                : `Sejak ${formatDateTime(item.started_at)} (Lokasi saat ini)`,
            variant: item.ended_at ? 'neutral' : 'info',
        }),
    );

    const tabs: Array<{ key: TabKey; label: string }> = [
        { key: 'status', label: 'Riwayat Status' },
        { key: 'location', label: 'Riwayat Lokasi' },
        {
            key: 'documents',
            label: `Dokumen (${asset.attachments.length})`,
        },
        { key: 'service', label: 'Servis' },
        { key: 'calibration', label: 'Kalibrasi & PM' },
        { key: 'loans', label: 'Peminjaman' },
    ];

    return (
        <AppLayout>
            <Head title={`${asset.name} (${asset.inventory_code})`} />

            <PageHeader
                title={asset.name}
                description={`${asset.inventory_code} • ${asset.subcategory_name || ''} • ${asset.unit_name || ''}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('assets.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Aset</span>
                            </Link>
                        </Button>
                        {can.update && (
                            <Button variant="secondary" asChild>
                                <Link href={route('assets.edit', asset.id)}>
                                    <Pencil className="h-4 w-4" />
                                    <span>Ubah</span>
                                </Link>
                            </Button>
                        )}
                        {can.print_label && (
                            <Button variant="secondary" asChild>
                                <Link
                                    href={`${route('assets.labels.index')}?ids=${asset.id}`}
                                >
                                    <Printer className="h-4 w-4" />
                                    <span>Cetak Label</span>
                                </Link>
                            </Button>
                        )}
                        {asset.active_opname && (
                            <Button
                                variant="secondary"
                                onClick={() =>
                                    router.post(
                                        route(
                                            'stock-opnames.check',
                                            asset.active_opname!.opname_id,
                                        ),
                                        {
                                            code: asset.inventory_code,
                                            found_room_id:
                                                asset.active_opname!.room_id,
                                            condition_found:
                                                asset.active_opname!.condition,
                                            label_ok: true,
                                        },
                                    )
                                }
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                <span>
                                    Tandai Ditemukan (
                                    {asset.active_opname.opname_number})
                                </span>
                            </Button>
                        )}
                        {can.report_ticket && (
                            <Button variant="primary" asChild>
                                <Link
                                    href={route('tickets.create', {
                                        asset_id: asset.id,
                                    })}
                                >
                                    <Wrench className="h-4 w-4" />
                                    <span>Laporkan Kerusakan</span>
                                </Link>
                            </Button>
                        )}
                        {can.validate && (
                            <Button
                                variant="primary"
                                onClick={() => setValidateOpen(true)}
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                <span>Validasi Siap Pakai</span>
                            </Button>
                        )}
                        {can.update_technical &&
                            technicalTransitions.length > 0 && (
                                <Button
                                    variant="primary"
                                    onClick={() => setTechDrawerOpen(true)}
                                >
                                    <Wrench className="h-4 w-4" />
                                    <span>Status Teknis</span>
                                </Button>
                            )}
                        {can.cancel && (
                            <Button
                                variant="danger"
                                onClick={() => setCancelOpen(true)}
                            >
                                <XCircle className="h-4 w-4" />
                                <span>Batalkan Draf</span>
                            </Button>
                        )}
                    </div>
                }
            />

            {/* Status & Flags Bar */}
            <div className="mb-6 flex flex-wrap items-center gap-2">
                <StatusBadge type="asset" value={asset.status} />
                <StatusBadge type="condition" value={asset.condition} />
                {asset.compliance_flags.map((flag) => (
                    <StatusBadge key={flag} type="compliance" value={flag} />
                ))}
                {asset.is_extracomptable && (
                    <StatusBadge
                        type="asset"
                        value="EKSTRAKOMPTABEL"
                        label="Ekstrakomptabel"
                        variant="neutral"
                    />
                )}
                {asset.is_cancelled && (
                    <StatusBadge
                        type="asset"
                        value="CANCELLED"
                        label="Draf Dibatalkan"
                        variant="danger"
                    />
                )}
            </div>

            {asset.is_cancelled && asset.cancelled_reason && (
                <Card className="mb-6 border-[var(--color-danger)] bg-[var(--color-danger-soft)] p-4 text-sm text-[var(--color-danger)]">
                    <strong>Draf ini telah dibatalkan</strong> pada{' '}
                    {formatDateTime(asset.cancelled_at)}. Alasan:{' '}
                    {asset.cancelled_reason}
                </Card>
            )}

            {asset.status === 'DIHAPUSKAN' && asset.disposal_sk && (
                <Card className="mb-6 border-[var(--color-border-strong)] bg-[var(--color-neutral-soft)] p-4 text-sm text-[var(--color-text)]">
                    Aset ini telah dihapuskan berdasarkan SK No.{' '}
                    <strong>{asset.disposal_sk.sk_number || '-'}</strong>{' '}
                    tanggal{' '}
                    <strong>
                        {asset.disposal_sk.sk_date
                            ? formatDate(asset.disposal_sk.sk_date)
                            : '-'}
                    </strong>
                    {asset.disposal_sk.follow_up_type_label
                        ? ` (${asset.disposal_sk.follow_up_type_label})`
                        : ''}
                    .
                </Card>
            )}

            {!asset.is_cancelled &&
                asset.status === 'TERDAFTAR_DRAFT' &&
                asset.requires_function_test && (
                    <Card className="mb-6 border-[var(--color-warning)] bg-[var(--color-warning-soft)] p-4 text-sm text-[var(--color-warning)]">
                        Aset medis/wajib kalibrasi ini tidak dapat divalidasi
                        langsung menjadi Siap Pakai. Aset harus melalui dokumen
                        Penerimaan Aset, Uji Fungsi oleh Teknisi, dan Konfirmasi
                        Unit.
                    </Card>
                )}

            <div className="grid gap-6 lg:grid-cols-12">
                {/* Left column: Profile & QR */}
                <div className="space-y-4 lg:col-span-5">
                    {asset.photo_url && (
                        <Card className="overflow-hidden p-4">
                            <img
                                src={asset.photo_url}
                                alt={asset.name}
                                className="max-h-64 w-full rounded-[var(--radius-md)] object-cover"
                            />
                        </Card>
                    )}

                    <Card className="p-6">
                        <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                            Profil Aset
                        </h2>
                        <dl>
                            <ProfileRow
                                label="Kode Inventaris"
                                value={
                                    <span className="font-mono">
                                        {asset.inventory_code}
                                    </span>
                                }
                            />
                            <ProfileRow
                                label="Kategori / Sub-kategori"
                                value={`${asset.category_name || '-'} — ${asset.subcategory_name || '-'}`}
                            />
                            <ProfileRow
                                label="Kode Barang BMD"
                                value={asset.bmd_code}
                            />
                            <ProfileRow
                                label="Merek / Model"
                                value={`${asset.brand_name || '-'} ${asset.model}`}
                            />
                            <ProfileRow
                                label="Nomor Seri"
                                value={
                                    <span className="font-mono">
                                        {asset.serial_number || '-'}
                                    </span>
                                }
                            />
                            <ProfileRow
                                label="Tahun Pembuatan"
                                value={asset.manufacture_year}
                            />
                            <ProfileRow
                                label="Lokasi Saat Ini"
                                value={`${asset.room_name || '-'} (${asset.floor_name || ''}, ${asset.building_name || ''})`}
                            />
                            <ProfileRow
                                label="Unit Penanggung Jawab"
                                value={asset.unit_name}
                            />
                            <ProfileRow
                                label="Nomor Izin Edar"
                                value={asset.permit_number}
                            />
                            <ProfileRow
                                label="Kelas Risiko"
                                value={asset.risk_class}
                            />
                            <ProfileRow
                                label="Wajib Kalibrasi"
                                value={
                                    asset.requires_calibration ? 'Ya' : 'Tidak'
                                }
                            />
                            {asset.parent_asset && (
                                <ProfileRow
                                    label="Aset Induk"
                                    value={
                                        <Link
                                            href={route(
                                                'assets.show',
                                                asset.parent_asset.id,
                                            )}
                                            className="text-[var(--color-accent)] hover:underline"
                                        >
                                            {asset.parent_asset.inventory_code}{' '}
                                            — {asset.parent_asset.name}
                                        </Link>
                                    }
                                />
                            )}
                        </dl>

                        {asset.child_assets.length > 0 && (
                            <div className="mt-4 border-t border-[var(--color-border)] pt-3">
                                <div className="mb-2 text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                    Komponen / Aset Anak
                                </div>
                                <div className="space-y-1.5">
                                    {asset.child_assets.map((child) => (
                                        <Link
                                            key={child.id}
                                            href={route(
                                                'assets.show',
                                                child.id,
                                            )}
                                            className="flex items-center justify-between rounded-[var(--radius-sm)] bg-[var(--color-surface-muted)] px-3 py-2 text-xs hover:bg-[var(--color-border)]"
                                        >
                                            <span className="font-medium text-[var(--color-text)]">
                                                {child.name}
                                            </span>
                                            <span className="font-mono text-[var(--color-text-muted)]">
                                                {child.inventory_code}
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        )}
                    </Card>

                    <Card className="p-6">
                        <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                            Perolehan & Garansi
                        </h2>
                        <dl>
                            <ProfileRow
                                label="Tanggal Perolehan"
                                value={formatDate(asset.acquisition_date)}
                            />
                            <ProfileRow
                                label="Sumber Dana"
                                value={asset.funding_source_name}
                            />
                            {canViewValue && (
                                <>
                                    <ProfileRow
                                        label="Nilai Perolehan"
                                        value={
                                            <span className="font-semibold tabular-nums">
                                                {formatRupiah(
                                                    asset.acquisition_value,
                                                )}
                                            </span>
                                        }
                                    />
                                    <ProfileRow
                                        label="Nilai Residu"
                                        value={
                                            <span className="tabular-nums">
                                                {formatRupiah(
                                                    asset.residual_value,
                                                )}
                                            </span>
                                        }
                                    />
                                    <ProfileRow
                                        label="Akumulasi Penyusutan"
                                        value={
                                            <span className="tabular-nums">
                                                {formatRupiah(
                                                    asset.accumulated_depreciation ??
                                                        0,
                                                )}
                                            </span>
                                        }
                                    />
                                    <ProfileRow
                                        label="Nilai Buku Saat Ini"
                                        value={
                                            <span className="font-semibold tabular-nums text-[var(--color-accent)]">
                                                {formatRupiah(
                                                    asset.book_value ?? 0,
                                                )}
                                            </span>
                                        }
                                    />
                                </>
                            )}
                            <ProfileRow
                                label="Umur Ekonomis"
                                value={`${asset.useful_life_months} bulan`}
                            />
                            <ProfileRow
                                label="Nomor Kontrak / BAST"
                                value={asset.contract_number}
                            />
                            <ProfileRow
                                label="Vendor / Penyedia"
                                value={
                                    asset.vendor_name
                                        ? `${asset.vendor_name}${asset.vendor_phone ? ` (${asset.vendor_phone})` : ''}`
                                        : '-'
                                }
                            />
                            <ProfileRow
                                label="Masa Garansi"
                                value={
                                    asset.warranty_starts_on ||
                                    asset.warranty_ends_on
                                        ? `${formatDate(asset.warranty_starts_on)} s.d. ${formatDate(asset.warranty_ends_on)}`
                                        : '-'
                                }
                            />
                        </dl>
                    </Card>

                    {/* Small QR Card */}
                    {asset.service_contracts &&
                        asset.service_contracts.length > 0 && (
                            <Card className="p-6">
                                <h3 className="mb-3 text-sm font-semibold text-[var(--color-text)]">
                                    Kontrak Servis Terkait
                                </h3>
                                <div className="space-y-2">
                                    {asset.service_contracts.map((c) => (
                                        <Link
                                            key={c.id}
                                            href={route('contracts.show', c.id)}
                                            className="block rounded-[10px] border border-[var(--color-border)] p-2.5 text-xs hover:bg-[var(--color-surface-muted)]"
                                        >
                                            <div className="font-mono font-semibold text-[var(--color-text)]">
                                                {c.number}
                                            </div>
                                            <div className="text-[var(--color-text-muted)]">
                                                {c.vendor_name || '-'} • s.d.{' '}
                                                {c.ends_on
                                                    ? formatDate(c.ends_on)
                                                    : '-'}
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            </Card>
                        )}
                    <Card className="p-6">
                        <div className="flex items-center gap-4">
                            <div
                                className="shrink-0 rounded-[var(--radius-sm)] border border-[var(--color-border)] bg-white p-2"
                                dangerouslySetInnerHTML={{
                                    __html: asset.qr_svg,
                                }}
                            />
                            <div className="min-w-0 flex-1 space-y-1">
                                <div className="text-sm font-semibold text-[var(--color-text)]">
                                    Kode QR Aset
                                </div>
                                <div className="font-mono text-xs text-[var(--color-text-secondary)]">
                                    {asset.inventory_code}
                                </div>
                                <div className="truncate text-[11px] text-[var(--color-text-muted)]">
                                    {asset.qr_url}
                                </div>
                                <div className="flex flex-wrap gap-2 pt-2">
                                    {can.print_label && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={`${route('assets.labels.index')}?ids=${asset.id}`}
                                            >
                                                <Printer className="h-3.5 w-3.5" />
                                                <span>Cetak Label</span>
                                            </Link>
                                        </Button>
                                    )}
                                    <Button variant="ghost" size="sm" asChild>
                                        <a
                                            href={asset.qr_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ExternalLink className="h-3.5 w-3.5" />
                                            <span>Tautan QR</span>
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </Card>

                    {asset.receipts.length > 0 && (
                        <Card className="p-6">
                            <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                                Dokumen Penerimaan (BAST)
                            </h2>
                            <div className="space-y-2">
                                {asset.receipts.map((r) => (
                                    <Link
                                        key={r.id}
                                        href={route('receipts.show', r.id)}
                                        className="flex items-center justify-between gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] p-3 transition-colors hover:bg-[var(--color-surface-muted)]"
                                    >
                                        <div>
                                            <div className="font-mono text-sm font-semibold text-[var(--color-accent)]">
                                                {r.number}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                BAST: {r.bast_number} •{' '}
                                                {formatDate(r.received_on)}
                                            </div>
                                        </div>
                                        <StatusBadge
                                            type="receipt"
                                            value={r.status}
                                        />
                                    </Link>
                                ))}
                            </div>
                        </Card>
                    )}
                </div>

                {/* Right column: History & Module Tabs */}
                <div className="space-y-4 lg:col-span-7">
                    <nav
                        aria-label="Tab riwayat aset"
                        className="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0"
                    >
                        <div className="flex w-max gap-2">
                            {tabs.map((tab) => {
                                const active = activeTab === tab.key;
                                return (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setActiveTab(tab.key)}
                                        className={cn(
                                            'inline-flex h-9 items-center whitespace-nowrap rounded-full px-4 text-sm font-medium transition-colors',
                                            active
                                                ? 'bg-[var(--color-dark)] text-white'
                                                : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-muted)]',
                                        )}
                                    >
                                        {tab.label}
                                    </button>
                                );
                            })}
                        </div>
                    </nav>

                    <Card className="p-6">
                        {activeTab === 'status' && (
                            <div className="space-y-4">
                                <h3 className="text-base font-semibold text-[var(--color-text)]">
                                    Riwayat Perubahan Status & Kondisi
                                </h3>
                                <Timeline items={statusTimeline} />
                            </div>
                        )}

                        {activeTab === 'location' && (
                            <div className="space-y-4">
                                <h3 className="text-base font-semibold text-[var(--color-text)]">
                                    Riwayat Lokasi & Penempatan
                                </h3>
                                <Timeline items={locationTimeline} />
                            </div>
                        )}

                        {activeTab === 'documents' && (
                            <div className="space-y-6">
                                <h3 className="text-base font-semibold text-[var(--color-text)]">
                                    Dokumen & Lampiran
                                </h3>

                                {can.upload_attachment && (
                                    <form
                                        onSubmit={handleAttachmentSubmit}
                                        className="space-y-4 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4"
                                    >
                                        <div className="text-sm font-medium text-[var(--color-text)]">
                                            Unggah Dokumen Baru
                                        </div>
                                        <SelectField
                                            label="Kategori Dokumen"
                                            name="category"
                                            value={attachmentForm.data.category}
                                            onValueChange={(val) =>
                                                attachmentForm.setData(
                                                    'category',
                                                    val,
                                                )
                                            }
                                            options={attachmentCategories}
                                            required
                                            error={
                                                attachmentForm.errors.category
                                            }
                                        />
                                        <FileDropzone
                                            accept="application/pdf,image/jpeg,image/png"
                                            maxSizeMb={10}
                                            multiple={false}
                                            label="Pilih PDF, JPG, atau PNG"
                                            description="Maksimal 10 MB per berkas"
                                            onFilesSelected={(files) =>
                                                attachmentForm.setData(
                                                    'file',
                                                    files[0] ?? null,
                                                )
                                            }
                                        />
                                        {attachmentForm.errors.file && (
                                            <p className="text-xs text-[var(--color-danger)]">
                                                {attachmentForm.errors.file}
                                            </p>
                                        )}
                                        <div className="flex justify-end">
                                            <Button
                                                type="submit"
                                                variant="primary"
                                                size="sm"
                                                disabled={
                                                    !attachmentForm.data.file
                                                }
                                                loading={
                                                    attachmentForm.processing
                                                }
                                            >
                                                <Upload className="h-4 w-4" />
                                                <span>Unggah Lampiran</span>
                                            </Button>
                                        </div>
                                    </form>
                                )}

                                {asset.attachments.length === 0 ? (
                                    <EmptyState
                                        icon={FileText}
                                        title="Belum ada dokumen lampiran"
                                        description="Unggah manual book, BAST, sertifikat, atau foto pendukung lainnya."
                                    />
                                ) : (
                                    <div className="divide-y divide-[var(--color-border)] rounded-[var(--radius-md)] border border-[var(--color-border)]">
                                        {asset.attachments.map((doc) => (
                                            <div
                                                key={doc.id}
                                                className="flex flex-col justify-between gap-3 p-3.5 sm:flex-row sm:items-center"
                                            >
                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-2">
                                                        <span className="truncate text-sm font-medium text-[var(--color-text)]">
                                                            {doc.original_name}
                                                        </span>
                                                        <StatusBadge
                                                            type="asset"
                                                            value={doc.category}
                                                            label={
                                                                doc.category_label
                                                            }
                                                            variant="info"
                                                        />
                                                    </div>
                                                    <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                                                        {(
                                                            doc.size / 1024
                                                        ).toFixed(1)}{' '}
                                                        KB • Diunggah{' '}
                                                        {formatDateTime(
                                                            doc.created_at,
                                                        )}{' '}
                                                        {doc.uploaded_by
                                                            ? `oleh ${doc.uploaded_by}`
                                                            : ''}
                                                    </div>
                                                </div>
                                                <Button
                                                    variant="secondary"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <a href={doc.download_url}>
                                                        <Download className="h-3.5 w-3.5" />
                                                        <span>Unduh</span>
                                                    </a>
                                                </Button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {activeTab === 'service' &&
                            (asset.tickets.length === 0 ? (
                                <EmptyState
                                    icon={Wrench}
                                    title="Belum ada riwayat servis"
                                    description="Belum ada tiket kerusakan atau perbaikan korektif pada aset ini."
                                />
                            ) : (
                                <div className="space-y-2.5">
                                    {asset.tickets.map((t) => (
                                        <Link
                                            key={t.id}
                                            href={route('tickets.show', t.id)}
                                            className="block rounded-[12px] border border-[var(--color-border)] p-3.5 transition hover:bg-[var(--color-surface-muted)]"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="font-mono text-sm font-semibold text-[var(--color-text)]">
                                                    {t.number}
                                                </div>
                                                <div className="flex items-center gap-1.5">
                                                    <StatusBadge
                                                        type="urgency"
                                                        value={t.urgency}
                                                    />
                                                    <StatusBadge
                                                        type="ticket"
                                                        value={t.status}
                                                    />
                                                </div>
                                            </div>
                                            <p className="mt-1.5 line-clamp-2 text-sm text-[var(--color-text-secondary)]">
                                                {t.symptom}
                                            </p>
                                            <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--color-text-muted)]">
                                                <span>
                                                    Pelapor:{' '}
                                                    {t.reporter_name || '-'} •
                                                    Teknisi:{' '}
                                                    {t.assignee_name ||
                                                        'Belum ditugaskan'}
                                                </span>
                                                <span>
                                                    {t.created_at
                                                        ? formatDateTime(
                                                              t.created_at,
                                                          )
                                                        : '-'}
                                                </span>
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            ))}

                        {activeTab === 'calibration' &&
                            (asset.maintenance_schedules.length === 0 &&
                            asset.maintenance_records.length === 0 ? (
                                <EmptyState
                                    icon={Activity}
                                    title="Belum ada riwayat kalibrasi & PM"
                                    description="Belum ada jadwal atau catatan pelaksanaan PM/Kalibrasi pada aset ini."
                                />
                            ) : (
                                <div className="space-y-4">
                                    {asset.maintenance_schedules.length > 0 && (
                                        <div className="space-y-2">
                                            <div className="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                                Jadwal Aktif
                                            </div>
                                            {asset.maintenance_schedules.map(
                                                (s) => (
                                                    <div
                                                        key={s.id}
                                                        className="flex flex-wrap items-center justify-between gap-2 rounded-[12px] border border-[var(--color-border)] p-3"
                                                    >
                                                        <div>
                                                            <div className="text-sm font-semibold text-[var(--color-text)]">
                                                                {s.type_label}{' '}
                                                                (Setiap{' '}
                                                                {
                                                                    s.interval_months
                                                                }{' '}
                                                                bulan)
                                                            </div>
                                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                                Pelaksana:{' '}
                                                                {
                                                                    s.planned_executor_label
                                                                }{' '}
                                                                • Jatuh tempo:{' '}
                                                                {s.next_due_on
                                                                    ? formatDate(
                                                                          s.next_due_on,
                                                                      )
                                                                    : '-'}
                                                            </div>
                                                        </div>
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    )}

                                    {asset.maintenance_records.length > 0 && (
                                        <div className="space-y-2">
                                            <div className="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                                Riwayat Pelaksanaan
                                            </div>
                                            {asset.maintenance_records.map(
                                                (r) => (
                                                    <div
                                                        key={r.id}
                                                        className="flex flex-wrap items-center justify-between gap-2 rounded-[12px] border border-[var(--color-border)] p-3"
                                                    >
                                                        <div>
                                                            <div className="flex items-center gap-2">
                                                                <span className="text-sm font-semibold text-[var(--color-text)]">
                                                                    {
                                                                        r.type_label
                                                                    }{' '}
                                                                    —{' '}
                                                                    {r.performed_on
                                                                        ? formatDate(
                                                                              r.performed_on,
                                                                          )
                                                                        : '-'}
                                                                </span>
                                                                <StatusBadge
                                                                    type="maintenance_result"
                                                                    value={
                                                                        r.result
                                                                    }
                                                                />
                                                            </div>
                                                            <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                                                                Pelaksana:{' '}
                                                                {
                                                                    r.executor_name
                                                                }
                                                                {r.certificate_number
                                                                    ? ` • No. Sertifikat: ${r.certificate_number}`
                                                                    : ''}
                                                            </div>
                                                        </div>
                                                        {r.certificate_download_url && (
                                                            <Button
                                                                size="sm"
                                                                variant="secondary"
                                                                asChild
                                                            >
                                                                <a
                                                                    href={
                                                                        r.certificate_download_url
                                                                    }
                                                                >
                                                                    <Download className="h-3.5 w-3.5" />
                                                                    <span>
                                                                        Sertifikat
                                                                    </span>
                                                                </a>
                                                            </Button>
                                                        )}
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}

                        {activeTab === 'loans' &&
                            (asset.loans.length === 0 ? (
                                <EmptyState
                                    icon={ArrowLeftRight}
                                    title="Belum ada riwayat peminjaman"
                                    description="Belum ada catatan peminjaman antar unit untuk aset ini."
                                />
                            ) : (
                                <div className="space-y-2.5">
                                    {asset.loans.map((l) => (
                                        <Link
                                            key={l.id}
                                            href={route('loans.show', l.id)}
                                            className="block rounded-[12px] border border-[var(--color-border)] p-3.5 transition hover:bg-[var(--color-surface-muted)]"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-mono text-sm font-semibold text-[var(--color-text)]">
                                                    {l.number}
                                                </span>
                                                <StatusBadge
                                                    type="loan"
                                                    value={l.status}
                                                />
                                            </div>
                                            <div className="mt-1 text-xs text-[var(--color-text-muted)]">
                                                {l.owner_unit_name} →{' '}
                                                {l.borrower_unit_name} •{' '}
                                                {l.starts_on
                                                    ? formatDate(l.starts_on)
                                                    : '-'}{' '}
                                                s.d.{' '}
                                                {l.due_on
                                                    ? formatDate(l.due_on)
                                                    : '-'}
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                            ))}
                    </Card>
                </div>
            </div>

            <ConfirmDialog
                open={validateOpen}
                onOpenChange={setValidateOpen}
                title="Validasi Aset Menjadi Siap Pakai?"
                description={`Aset ${asset.inventory_code} (${asset.name}) akan berstatus Siap Pakai dan dapat digunakan oleh unit ${asset.unit_name || ''}.`}
                confirmText="Ya, Validasi"
                loading={validating}
                onConfirm={handleValidateConfirm}
            />

            <ReasonDialog
                open={cancelOpen}
                onOpenChange={setCancelOpen}
                title={`Batalkan Draf ${asset.inventory_code}?`}
                description={
                    cancelReasons.length > 0
                        ? `Contoh alasan: "${cancelReasons[0]}". Draf yang dibatalkan tetap tercatat untuk keperluan audit dan tidak dapat divalidasi lagi.`
                        : 'Draf yang dibatalkan tetap tersimpan di arsip dan tidak dapat divalidasi lagi.'
                }
                confirmText="Batalkan Draf"
                variant="danger"
                minLength={10}
                onConfirm={handleCancelConfirm}
            />

            <Drawer
                open={techDrawerOpen}
                onOpenChange={setTechDrawerOpen}
                title="Perbarui Status Teknis"
                description={`${asset.inventory_code} — ${asset.name}`}
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setTechDrawerOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            form="tech-status-form"
                            variant="primary"
                            loading={techForm.processing}
                        >
                            Simpan Status
                        </Button>
                    </>
                }
            >
                <form
                    id="tech-status-form"
                    onSubmit={handleTechnicalSubmit}
                    className="space-y-4"
                >
                    <SelectField
                        label="Status Operasional Baru"
                        name="status"
                        value={techForm.data.status}
                        onValueChange={(v) => techForm.setData('status', v)}
                        options={technicalTransitions}
                        required
                        error={techForm.errors.status}
                    />
                    <SelectField
                        label="Kondisi Fisik"
                        name="condition"
                        value={techForm.data.condition}
                        onValueChange={(v) => techForm.setData('condition', v)}
                        options={[
                            { value: 'BAIK', label: 'Baik' },
                            { value: 'RUSAK_RINGAN', label: 'Rusak Ringan' },
                            { value: 'RUSAK_BERAT', label: 'Rusak Berat' },
                        ]}
                        required
                        error={techForm.errors.condition}
                    />
                    <TextareaField
                        label="Alasan / Catatan Teknis"
                        name="reason"
                        value={techForm.data.reason}
                        onChange={(e) =>
                            techForm.setData('reason', e.target.value)
                        }
                        required
                        placeholder="Tuliskan hasil pemeriksaan atau alasan perubahan status (min. 10 karakter)"
                        error={techForm.errors.reason}
                    />
                </form>
            </Drawer>
        </AppLayout>
    );
}
