import {
    ApprovalStepper,
    type StepItem,
} from '@/components/display/approval-stepper';
import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { FileDropzone } from '@/components/form/file-dropzone';
import { SelectField, TextareaField } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Drawer } from '@/components/ui/drawer';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ClipboardCheck,
    Download,
    FileText,
    Pencil,
    Send,
    Undo2,
    Upload,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

interface ReceiptAttachment {
    id: number;
    original_name: string;
    mime?: string;
    size: number;
    uploaded_by?: string | null;
    created_at?: string;
    download_url: string;
}

interface ReceiptItemDetail {
    id: number;
    asset_id: number;
    inventory_code: string;
    asset_name: string;
    subcategory_name: string;
    category_name: string;
    brand_model: string;
    serial_number: string | null;
    unit_name: string;
    room_name: string;
    asset_status: string;
    acquisition_value: number | null;
    requires_function_test: boolean;
    function_test_result: string | null;
    function_test_notes: string | null;
    tested_by_name: string | null;
    tested_at: string | null;
    confirmed_by_name: string | null;
    confirmed_at: string | null;
    returned_by_name: string | null;
    returned_at: string | null;
    return_reason: string | null;
    attachments: ReceiptAttachment[];
    can_function_test: boolean;
    can_confirm: boolean;
    can_return: boolean;
}

interface ReceiptDetail {
    id: number;
    number: string;
    bast_number: string;
    received_on: string;
    vendor_name: string;
    funding_source_name: string;
    contract_number: string | null;
    notes: string | null;
    status: string;
    created_by_name: string | null;
    created_at: string | null;
    has_function_test_items: boolean;
    attachments: ReceiptAttachment[];
    items: ReceiptItemDetail[];
}

interface ShowProps {
    receipt: ReceiptDetail;
    canViewValue: boolean;
    can: {
        update: boolean;
        submit: boolean;
        upload_bast: boolean;
    };
    functionTestResults: Array<{ value: string; label: string }>;
}

function buildSteps(receipt: ReceiptDetail): StepItem[] {
    const { status, has_function_test_items: hasTest } = receipt;

    if (status === 'DRAF') {
        return [
            { title: 'Draf', description: 'Persiapan BAST', status: 'active' },
            {
                title: 'Uji Fungsi',
                description: hasTest
                    ? 'Khusus alat medis'
                    : 'Jika ada alat medis',
                status: 'pending',
            },
            { title: 'Konfirmasi Unit', status: 'pending' },
            { title: 'Selesai', status: 'pending' },
        ];
    }

    if (status === 'MENUNGGU_UJI_FUNGSI') {
        return [
            { title: 'Draf', status: 'completed' },
            {
                title: 'Uji Fungsi',
                description: 'Menunggu teknisi',
                status: 'active',
            },
            { title: 'Konfirmasi Unit', status: 'pending' },
            { title: 'Selesai', status: 'pending' },
        ];
    }

    if (status === 'MENUNGGU_KONFIRMASI_UNIT') {
        return [
            { title: 'Draf', status: 'completed' },
            {
                title: 'Uji Fungsi',
                description: hasTest ? 'Selesai diuji' : 'Dilewati (non-medis)',
                status: 'completed',
            },
            {
                title: 'Konfirmasi Unit',
                description: 'Menunggu PJ Unit',
                status: 'active',
            },
            { title: 'Selesai', status: 'pending' },
        ];
    }

    return [
        { title: 'Draf', status: 'completed' },
        {
            title: 'Uji Fungsi',
            description: receipt.items.some((item) => item.returned_at)
                ? 'Ada item diretur'
                : hasTest
                  ? 'Lulus'
                  : 'Dilewati (non-medis)',
            status: 'completed',
        },
        { title: 'Konfirmasi Unit', status: 'completed' },
        { title: 'Selesai', status: 'completed' },
    ];
}

export default function ReceiptsShow({
    receipt,
    canViewValue,
    can,
    functionTestResults,
}: ShowProps) {
    const [submitOpen, setSubmitOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [confirmingItem, setConfirmingItem] =
        useState<ReceiptItemDetail | null>(null);
    const [confirming, setConfirming] = useState(false);
    const [testingItem, setTestingItem] = useState<ReceiptItemDetail | null>(
        null,
    );

    const [returningItem, setReturningItem] =
        useState<ReceiptItemDetail | null>(null);

    const bastForm = useForm<{ file: File | null }>({ file: null });
    const returnForm = useForm<{ reason: string }>({ reason: '' });
    const testForm = useForm<{
        function_test_result: string;
        function_test_notes: string;
        attachment: File | null;
    }>({
        function_test_result: functionTestResults[0]?.value ?? 'LULUS',
        function_test_notes: '',
        attachment: null,
    });

    const handleSubmitReceipt = () => {
        setSubmitting(true);
        router.post(
            route('receipts.submit', receipt.id),
            {},
            {
                onFinish: () => {
                    setSubmitting(false);
                    setSubmitOpen(false);
                },
            },
        );
    };

    const handleBastUpload = (e: FormEvent) => {
        e.preventDefault();
        bastForm.post(route('receipts.bast', receipt.id), {
            forceFormData: true,
            onSuccess: () => bastForm.reset('file'),
        });
    };

    const openTestDrawer = (item: ReceiptItemDetail) => {
        testForm.clearErrors();
        testForm.setData({
            function_test_result: item.function_test_result ?? 'LULUS',
            function_test_notes: item.function_test_notes ?? '',
            attachment: null,
        });
        setTestingItem(item);
    };

    const handleTestSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!testingItem) return;

        testForm.post(
            route('receipts.items.function-test', [receipt.id, testingItem.id]),
            {
                forceFormData: true,
                onSuccess: () => {
                    setTestingItem(null);
                    testForm.reset();
                },
            },
        );
    };

    const handleConfirmItem = () => {
        if (!confirmingItem) return;
        setConfirming(true);
        router.post(
            route('receipts.items.confirm', [receipt.id, confirmingItem.id]),
            {},
            {
                onFinish: () => {
                    setConfirming(false);
                    setConfirmingItem(null);
                },
            },
        );
    };

    const openReturnDrawer = (item: ReceiptItemDetail) => {
        returnForm.clearErrors();
        returnForm.setData('reason', item.function_test_notes ?? '');
        setReturningItem(item);
    };

    const handleReturnSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!returningItem) return;

        returnForm.post(
            route('receipts.items.return', [receipt.id, returningItem.id]),
            {
                onSuccess: () => {
                    setReturningItem(null);
                    returnForm.reset();
                },
            },
        );
    };

    return (
        <AppLayout>
            <Head title={`Penerimaan ${receipt.number}`} />

            <PageHeader
                title={receipt.number}
                description={`BAST: ${receipt.bast_number} • ${receipt.vendor_name}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('receipts.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Penerimaan</span>
                            </Link>
                        </Button>
                        {can.update && (
                            <Button variant="secondary" asChild>
                                <Link href={route('receipts.edit', receipt.id)}>
                                    <Pencil className="h-4 w-4" />
                                    <span>Ubah</span>
                                </Link>
                            </Button>
                        )}
                        {can.submit && (
                            <Button
                                variant="primary"
                                onClick={() => setSubmitOpen(true)}
                            >
                                <Send className="h-4 w-4" />
                                <span>Ajukan Penerimaan</span>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="mb-4 flex items-center gap-2">
                <StatusBadge type="receipt" value={receipt.status} />
            </div>

            <div className="space-y-6">
                {/* Stepper */}
                <Card className="p-4 sm:p-6">
                    <ApprovalStepper steps={buildSteps(receipt)} />
                </Card>

                {/* Header Info + BAST Document */}
                <div className="grid gap-6 lg:grid-cols-12">
                    <Card className="p-6 lg:col-span-7">
                        <h2 className="mb-4 text-base font-semibold text-[var(--color-text)]">
                            Ringkasan Dokumen BAST
                        </h2>
                        <dl className="divide-y divide-[var(--color-border)] text-sm">
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Nomor Penerimaan
                                </dt>
                                <dd className="font-mono font-semibold text-[var(--color-text)]">
                                    {receipt.number}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Nomor BAST
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {receipt.bast_number}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Tanggal Diterima
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {formatDate(receipt.received_on)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Vendor / Penyedia
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {receipt.vendor_name}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Sumber Dana
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {receipt.funding_source_name}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Nomor Kontrak
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {receipt.contract_number || '-'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-4 py-2.5">
                                <dt className="text-[var(--color-text-muted)]">
                                    Dicatat Oleh
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {receipt.created_by_name || '-'}
                                </dd>
                            </div>
                        </dl>
                        {receipt.notes && (
                            <div className="mt-4 rounded-[var(--radius-md)] bg-[var(--color-surface-muted)] p-3 text-xs text-[var(--color-text-secondary)]">
                                <strong>Catatan:</strong> {receipt.notes}
                            </div>
                        )}
                    </Card>

                    <Card className="space-y-4 p-6 lg:col-span-5">
                        <h2 className="text-base font-semibold text-[var(--color-text)]">
                            Dokumen BAST
                        </h2>

                        {can.upload_bast && (
                            <form
                                onSubmit={handleBastUpload}
                                className="space-y-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-3.5"
                            >
                                <FileDropzone
                                    accept="application/pdf,image/jpeg,image/png"
                                    maxSizeMb={10}
                                    multiple={false}
                                    label="Unggah file BAST (PDF/JPG/PNG)"
                                    description="Maksimal 10 MB"
                                    onFilesSelected={(files) =>
                                        bastForm.setData(
                                            'file',
                                            files[0] ?? null,
                                        )
                                    }
                                />
                                {bastForm.errors.file && (
                                    <p className="text-xs text-[var(--color-danger)]">
                                        {bastForm.errors.file}
                                    </p>
                                )}
                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        size="sm"
                                        disabled={!bastForm.data.file}
                                        loading={bastForm.processing}
                                    >
                                        <Upload className="h-4 w-4" />
                                        <span>Unggah BAST</span>
                                    </Button>
                                </div>
                            </form>
                        )}

                        {receipt.attachments.length === 0 ? (
                            <EmptyState
                                icon={FileText}
                                title="Belum ada file BAST"
                                description="Salinan dokumen BAST yang diunggah akan tampil di sini."
                            />
                        ) : (
                            <div className="divide-y divide-[var(--color-border)] rounded-[var(--radius-md)] border border-[var(--color-border)]">
                                {receipt.attachments.map((doc) => (
                                    <div
                                        key={doc.id}
                                        className="flex items-center justify-between gap-3 p-3"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-medium text-[var(--color-text)]">
                                                {doc.original_name}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {(doc.size / 1024).toFixed(1)}{' '}
                                                KB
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
                    </Card>
                </div>

                {/* Receipt Items */}
                <Card className="p-6">
                    <h2 className="mb-4 text-base font-semibold text-[var(--color-text)]">
                        Daftar Item Aset ({receipt.items.length})
                    </h2>

                    {/* Desktop Table */}
                    <div className="hidden overflow-x-auto rounded-[var(--radius-md)] border border-[var(--color-border)] sm:block">
                        <table className="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr className="border-b border-[var(--color-border-strong)] bg-white text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                    <th className="px-4 py-3">Aset</th>
                                    <th className="px-4 py-3">
                                        Unit & Ruangan Tujuan
                                    </th>
                                    <th className="px-4 py-3">Uji Fungsi</th>
                                    <th className="px-4 py-3">
                                        Konfirmasi Unit
                                    </th>
                                    <th className="px-4 py-3">Status Aset</th>
                                    <th className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--color-border)]">
                                {receipt.items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route(
                                                    'assets.show',
                                                    item.asset_id,
                                                )}
                                                className="font-medium text-[var(--color-text)] hover:text-[var(--color-accent)] hover:underline"
                                            >
                                                {item.asset_name}
                                            </Link>
                                            <div className="mt-0.5 font-mono text-xs text-[var(--color-text-muted)]">
                                                {item.inventory_code} •{' '}
                                                {item.brand_model}
                                            </div>
                                            {canViewValue &&
                                                item.acquisition_value !==
                                                    null && (
                                                    <div className="mt-0.5 text-xs tabular-nums text-[var(--color-text-secondary)]">
                                                        {formatRupiah(
                                                            item.acquisition_value,
                                                        )}
                                                    </div>
                                                )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="text-sm text-[var(--color-text)]">
                                                {item.room_name}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {item.unit_name}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {!item.requires_function_test ? (
                                                <span className="text-xs text-[var(--color-text-muted)]">
                                                    Tidak diperlukan
                                                </span>
                                            ) : (
                                                <div className="space-y-1">
                                                    {item.function_test_result ? (
                                                        <StatusBadge
                                                            type="function_test"
                                                            value={
                                                                item.function_test_result
                                                            }
                                                        />
                                                    ) : (
                                                        <StatusBadge
                                                            type="asset"
                                                            value="PENDING"
                                                            label="Menunggu Uji Fungsi"
                                                            variant="warning"
                                                        />
                                                    )}
                                                    {item.function_test_notes && (
                                                        <div className="text-xs text-[var(--color-text-secondary)]">
                                                            {
                                                                item.function_test_notes
                                                            }
                                                        </div>
                                                    )}
                                                    {item.tested_by_name && (
                                                        <div className="text-[11px] text-[var(--color-text-muted)]">
                                                            Oleh{' '}
                                                            {
                                                                item.tested_by_name
                                                            }
                                                        </div>
                                                    )}
                                                    {item.attachments.map(
                                                        (att) => (
                                                            <a
                                                                key={att.id}
                                                                href={
                                                                    att.download_url
                                                                }
                                                                className="inline-flex items-center gap-1 text-xs text-[var(--color-accent)] hover:underline"
                                                            >
                                                                <Download className="h-3 w-3" />
                                                                <span>
                                                                    {
                                                                        att.original_name
                                                                    }
                                                                </span>
                                                            </a>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {item.confirmed_at ? (
                                                <div className="space-y-0.5 text-xs">
                                                    <StatusBadge
                                                        type="asset"
                                                        value="CONFIRMED"
                                                        label="Diterima"
                                                        variant="success"
                                                    />
                                                    <div className="text-[var(--color-text-muted)]">
                                                        {item.confirmed_by_name}{' '}
                                                        •{' '}
                                                        {formatDateTime(
                                                            item.confirmed_at,
                                                        )}
                                                    </div>
                                                </div>
                                            ) : item.returned_at ? (
                                                <div className="space-y-0.5 text-xs">
                                                    <StatusBadge
                                                        type="asset"
                                                        value="RETURNED"
                                                        label="Diretur ke Vendor"
                                                        variant="danger"
                                                    />
                                                    <div className="text-[var(--color-text-muted)]">
                                                        {item.returned_by_name}{' '}
                                                        •{' '}
                                                        {formatDateTime(
                                                            item.returned_at,
                                                        )}
                                                    </div>
                                                    {item.return_reason && (
                                                        <div className="text-[var(--color-text-muted)]">
                                                            {item.return_reason}
                                                        </div>
                                                    )}
                                                </div>
                                            ) : (
                                                <span className="text-xs text-[var(--color-text-muted)]">
                                                    Belum dikonfirmasi
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                type="asset"
                                                value={item.asset_status}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                {item.can_function_test && (
                                                    <Button
                                                        variant="secondary"
                                                        size="sm"
                                                        onClick={() =>
                                                            openTestDrawer(item)
                                                        }
                                                    >
                                                        <ClipboardCheck className="h-3.5 w-3.5" />
                                                        <span>Uji Fungsi</span>
                                                    </Button>
                                                )}
                                                {item.can_confirm && (
                                                    <Button
                                                        variant="primary"
                                                        size="sm"
                                                        onClick={() =>
                                                            setConfirmingItem(
                                                                item,
                                                            )
                                                        }
                                                    >
                                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                                        <span>Konfirmasi</span>
                                                    </Button>
                                                )}
                                                {item.can_return && (
                                                    <Button
                                                        variant="secondary"
                                                        size="sm"
                                                        onClick={() =>
                                                            openReturnDrawer(
                                                                item,
                                                            )
                                                        }
                                                    >
                                                        <Undo2 className="h-3.5 w-3.5" />
                                                        <span>Retur</span>
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Mobile Cards (< 640px) */}
                    <div className="space-y-3 sm:hidden">
                        {receipt.items.map((item) => (
                            <Card key={item.id} className="space-y-3 p-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <Link
                                            href={route(
                                                'assets.show',
                                                item.asset_id,
                                            )}
                                            className="text-sm font-semibold text-[var(--color-text)] hover:text-[var(--color-accent)]"
                                        >
                                            {item.asset_name}
                                        </Link>
                                        <div className="font-mono text-xs text-[var(--color-text-muted)]">
                                            {item.inventory_code}
                                        </div>
                                    </div>
                                    <StatusBadge
                                        type="asset"
                                        value={item.asset_status}
                                    />
                                </div>
                                <div className="text-xs text-[var(--color-text-secondary)]">
                                    {item.room_name} ({item.unit_name})
                                </div>
                                {item.returned_at && (
                                    <StatusBadge
                                        type="asset"
                                        value="RETURNED"
                                        label="Diretur ke Vendor"
                                        variant="danger"
                                    />
                                )}
                                {item.requires_function_test && (
                                    <div className="space-y-1">
                                        {item.function_test_result ? (
                                            <StatusBadge
                                                type="function_test"
                                                value={
                                                    item.function_test_result
                                                }
                                            />
                                        ) : (
                                            <StatusBadge
                                                type="asset"
                                                value="PENDING"
                                                label="Menunggu Uji Fungsi"
                                                variant="warning"
                                            />
                                        )}
                                        {item.function_test_notes && (
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {item.function_test_notes}
                                            </div>
                                        )}
                                    </div>
                                )}
                                <div className="flex flex-wrap justify-end gap-2 border-t border-[var(--color-border)] pt-2">
                                    {item.can_function_test && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            onClick={() => openTestDrawer(item)}
                                        >
                                            <ClipboardCheck className="h-3.5 w-3.5" />
                                            <span>Uji Fungsi</span>
                                        </Button>
                                    )}
                                    {item.can_confirm && (
                                        <Button
                                            variant="primary"
                                            size="sm"
                                            onClick={() =>
                                                setConfirmingItem(item)
                                            }
                                        >
                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                            <span>Konfirmasi Terima</span>
                                        </Button>
                                    )}
                                    {item.can_return && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            onClick={() =>
                                                openReturnDrawer(item)
                                            }
                                        >
                                            <Undo2 className="h-3.5 w-3.5" />
                                            <span>Retur ke Vendor</span>
                                        </Button>
                                    )}
                                </div>
                            </Card>
                        ))}
                    </div>
                </Card>
            </div>

            {/* Submit Confirm Dialog */}
            <ConfirmDialog
                open={submitOpen}
                onOpenChange={setSubmitOpen}
                title={`Ajukan Penerimaan ${receipt.number}?`}
                description={
                    receipt.has_function_test_items
                        ? 'Dokumen berisi alat medis/wajib kalibrasi dan akan diteruskan ke Teknisi Pemeliharaan untuk Uji Fungsi.'
                        : 'Dokumen berisi aset non-medis dan akan langsung diteruskan ke Penanggung Jawab Unit untuk konfirmasi.'
                }
                confirmText="Ya, Ajukan"
                loading={submitting}
                onConfirm={handleSubmitReceipt}
            />

            {/* Confirm Item Dialog */}
            <ConfirmDialog
                open={confirmingItem !== null}
                onOpenChange={(open) => {
                    if (!open) setConfirmingItem(null);
                }}
                title="Konfirmasi Penerimaan Aset?"
                description={
                    confirmingItem
                        ? `Aset ${confirmingItem.inventory_code} (${confirmingItem.asset_name}) akan ditempatkan di ${confirmingItem.room_name}, berstatus Siap Pakai, dan jadwal PM/kalibrasi awal akan dibuat otomatis.`
                        : ''
                }
                confirmText="Ya, Konfirmasi Siap Pakai"
                loading={confirming}
                onConfirm={handleConfirmItem}
            />

            {/* Function Test Drawer */}
            <Drawer
                open={testingItem !== null}
                onOpenChange={(open) => {
                    if (!open) setTestingItem(null);
                }}
                title="Catat Hasil Uji Fungsi"
                description={
                    testingItem
                        ? `${testingItem.inventory_code} — ${testingItem.asset_name}`
                        : undefined
                }
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setTestingItem(null)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            form="function-test-form"
                            variant="primary"
                            loading={testForm.processing}
                        >
                            Simpan Hasil Uji Fungsi
                        </Button>
                    </>
                }
            >
                <form
                    id="function-test-form"
                    onSubmit={handleTestSubmit}
                    className="space-y-4"
                >
                    <SelectField
                        label="Hasil Uji Fungsi"
                        name="function_test_result"
                        value={testForm.data.function_test_result}
                        onValueChange={(val) =>
                            testForm.setData('function_test_result', val)
                        }
                        options={functionTestResults}
                        required
                        error={testForm.errors.function_test_result}
                    />
                    <TextareaField
                        label="Catatan Uji Fungsi"
                        name="function_test_notes"
                        value={testForm.data.function_test_notes}
                        onChange={(e) =>
                            testForm.setData(
                                'function_test_notes',
                                e.target.value,
                            )
                        }
                        required={
                            testForm.data.function_test_result === 'TIDAK_LULUS'
                        }
                        placeholder={
                            testForm.data.function_test_result === 'TIDAK_LULUS'
                                ? 'Wajib diisi: jelaskan kerusakan & tindak lanjut retur ke vendor...'
                                : 'Parameter hasil commissioning / uji fungsi (opsional)...'
                        }
                        error={testForm.errors.function_test_notes}
                    />
                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Berita Acara / Sertifikat Uji Fungsi (Opsional)
                        </label>
                        <FileDropzone
                            accept="application/pdf,image/jpeg,image/png"
                            maxSizeMb={10}
                            multiple={false}
                            label="Pilih PDF, JPG, atau PNG"
                            description="Maksimal 10 MB"
                            onFilesSelected={(files) =>
                                testForm.setData('attachment', files[0] ?? null)
                            }
                        />
                        {testForm.errors.attachment && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {testForm.errors.attachment}
                            </p>
                        )}
                    </div>
                </form>
            </Drawer>

            {/* Return to Vendor Drawer */}
            <Drawer
                open={returningItem !== null}
                onOpenChange={(open) => {
                    if (!open) setReturningItem(null);
                }}
                title="Retur ke Vendor"
                description={
                    returningItem
                        ? `${returningItem.inventory_code} — ${returningItem.asset_name}`
                        : undefined
                }
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setReturningItem(null)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            form="return-item-form"
                            variant="danger"
                            loading={returnForm.processing}
                        >
                            Retur & Batalkan Draf Aset
                        </Button>
                    </>
                }
            >
                <form
                    id="return-item-form"
                    onSubmit={handleReturnSubmit}
                    className="space-y-4"
                >
                    <p className="text-sm text-[var(--color-text-secondary)]">
                        Item yang tidak lulus uji fungsi dikeluarkan dari
                        penerimaan ini. Draf asetnya dibatalkan dan tidak akan
                        menjadi Siap Pakai. Jika vendor mengirim unit pengganti,
                        catat sebagai aset baru pada penerimaan berikutnya.
                    </p>
                    <TextareaField
                        label="Alasan Retur"
                        name="reason"
                        value={returnForm.data.reason}
                        onChange={(e) =>
                            returnForm.setData('reason', e.target.value)
                        }
                        required
                        placeholder="Mis. layar tidak menyala, diretur untuk penggantian unit (minimal 10 karakter)..."
                        error={returnForm.errors.reason}
                    />
                    {(returnForm.errors as Record<string, string>).item && (
                        <p className="text-xs text-[var(--color-danger)]">
                            {(returnForm.errors as Record<string, string>).item}
                        </p>
                    )}
                </form>
            </Drawer>
        </AppLayout>
    );
}
