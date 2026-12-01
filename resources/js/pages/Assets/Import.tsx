import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { FileDropzone } from '@/components/form/file-dropzone';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime, formatNumber, formatRupiah } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    Upload,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

interface ImportHistoryItem {
    id: number;
    original_name: string | null;
    uploader_name: string | null;
    total_rows: number;
    success_rows: number;
    failed_rows: number;
    status: string;
    status_label: string;
    created_at: string;
}

interface PreviewErrorRow {
    row: number;
    inventory_code: string;
    name: string;
    messages: string[];
}

interface ValidPreviewRow {
    row: number;
    inventory_code: string;
    name: string;
    subcategory_name: string;
    room_name: string;
    unit_name: string;
    acquisition_value: number;
}

interface ImportPreview {
    import_id: number;
    original_name: string | null;
    total_rows: number;
    success_rows: number;
    failed_rows: number;
    valid_preview: ValidPreviewRow[];
    errors: PreviewErrorRow[];
}

interface ImportProps {
    history: ImportHistoryItem[];
    preview: ImportPreview | null;
}

export default function AssetsImport({ history, preview }: ImportProps) {
    const [confirming, setConfirming] = useState(false);

    const form = useForm<{ file: File | null }>({
        file: null,
    });

    const handlePreview = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('assets.import.preview'), {
            forceFormData: true,
        });
    };

    const handleConfirm = () => {
        if (!preview) return;
        setConfirming(true);
        router.post(
            route('assets.import.confirm', preview.import_id),
            {},
            {
                onFinish: () => setConfirming(false),
            },
        );
    };

    return (
        <AppLayout>
            <Head title="Impor Aset Massal" />

            <PageHeader
                title="Impor Data Aset Massal"
                description="Unggah spreadsheet Excel atau CSV untuk mencatat aset awal sebagai Draf."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <a href={route('assets.import.template')}>
                                <Download className="h-4 w-4" />
                                <span>Unduh Template Excel</span>
                            </a>
                        </Button>
                        <Button variant="secondary" asChild>
                            <Link href={route('assets.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Kembali</span>
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="space-y-6">
                {/* Upload Card */}
                <Card className="p-6">
                    <form onSubmit={handlePreview} className="space-y-4">
                        <div>
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                1. Unggah Berkas Template
                            </h2>
                            <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                                Gunakan template Excel resmi agar nama kolom dan
                                kode master (sub-kategori, ruangan, sumber dana)
                                sesuai.
                            </p>
                        </div>

                        <FileDropzone
                            accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                            maxSizeMb={10}
                            multiple={false}
                            label="Pilih berkas .xlsx, .xls, atau .csv"
                            description="Maksimal 10 MB per berkas"
                            onFilesSelected={(files) =>
                                form.setData('file', files[0] ?? null)
                            }
                        />
                        {form.errors.file && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {form.errors.file}
                            </p>
                        )}

                        <div className="flex justify-end">
                            <Button
                                type="submit"
                                variant="primary"
                                disabled={!form.data.file}
                                loading={form.processing}
                            >
                                <Upload className="h-4 w-4" />
                                <span>Periksa & Pratinjau</span>
                            </Button>
                        </div>
                    </form>
                </Card>

                {/* Preview Card */}
                {preview && (
                    <Card className="space-y-6 p-6">
                        <div className="flex flex-col justify-between gap-4 border-b border-[var(--color-border)] pb-4 sm:flex-row sm:items-center">
                            <div>
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    2. Hasil Pratinjau:{' '}
                                    {preview.original_name || 'Berkas Impor'}
                                </h2>
                                <p className="mt-0.5 text-xs text-[var(--color-text-muted)]">
                                    Hanya baris valid yang akan disimpan sebagai
                                    Draf. Baris bermasalah akan dilewati.
                                </p>
                            </div>
                            <Button
                                variant="primary"
                                disabled={preview.success_rows === 0}
                                loading={confirming}
                                onClick={handleConfirm}
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                <span>
                                    Simpan {formatNumber(preview.success_rows)}{' '}
                                    Aset Valid
                                </span>
                            </Button>
                        </div>

                        {/* Summary counters */}
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4">
                                <div className="text-xs text-[var(--color-text-muted)]">
                                    Total Baris Diperiksa
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums text-[var(--color-text)]">
                                    {formatNumber(preview.total_rows)}
                                </div>
                            </div>
                            <div className="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-success-soft)] p-4">
                                <div className="text-xs text-[var(--color-success)]">
                                    Siap Disimpan (Valid)
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums text-[var(--color-success)]">
                                    {formatNumber(preview.success_rows)}
                                </div>
                            </div>
                            <div className="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-danger-soft)] p-4">
                                <div className="text-xs text-[var(--color-danger)]">
                                    Baris Error (Dilewati)
                                </div>
                                <div className="mt-1 text-2xl font-semibold tabular-nums text-[var(--color-danger)]">
                                    {formatNumber(preview.failed_rows)}
                                </div>
                            </div>
                        </div>

                        {/* Error Rows Table */}
                        {preview.errors.length > 0 && (
                            <div className="space-y-2">
                                <div className="flex items-center gap-2 text-sm font-semibold text-[var(--color-danger)]">
                                    <AlertTriangle className="h-4 w-4" />
                                    <span>
                                        Daftar Baris Bermasalah (
                                        {preview.errors.length})
                                    </span>
                                </div>
                                <div className="overflow-x-auto rounded-[var(--radius-md)] border border-[var(--color-danger)]">
                                    <table className="w-full border-collapse text-left text-sm">
                                        <thead>
                                            <tr className="border-b border-[var(--color-border)] bg-[var(--color-danger-soft)] text-xs font-semibold uppercase text-[var(--color-danger)]">
                                                <th className="px-4 py-2.5">
                                                    Baris Excel
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Kode / Nama Aset
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Pesan Kesalahan
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[var(--color-border)] bg-white">
                                            {preview.errors.map((err) => (
                                                <tr
                                                    key={err.row}
                                                    className="bg-[var(--color-danger-soft)]/40"
                                                >
                                                    <td className="px-4 py-2.5 font-mono font-semibold tabular-nums text-[var(--color-danger)]">
                                                        Baris {err.row}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-[var(--color-text)]">
                                                        <div className="font-medium">
                                                            {err.name || '-'}
                                                        </div>
                                                        {err.inventory_code && (
                                                            <div className="font-mono text-xs text-[var(--color-text-muted)]">
                                                                {
                                                                    err.inventory_code
                                                                }
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-xs text-[var(--color-danger)]">
                                                        <ul className="list-disc space-y-0.5 pl-4">
                                                            {err.messages.map(
                                                                (msg, i) => (
                                                                    <li key={i}>
                                                                        {msg}
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}

                        {/* Valid Rows Preview */}
                        {preview.valid_preview.length > 0 && (
                            <div className="space-y-2">
                                <div className="text-sm font-semibold text-[var(--color-text)]">
                                    Pratinjau Data Valid (maks. 25 baris
                                    pertama)
                                </div>
                                <div className="overflow-x-auto rounded-[var(--radius-md)] border border-[var(--color-border)]">
                                    <table className="w-full border-collapse text-left text-sm">
                                        <thead>
                                            <tr className="border-b border-[var(--color-border-strong)] bg-[var(--color-surface-muted)] text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                                <th className="px-4 py-2.5">
                                                    Baris
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Kode Inventaris
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Nama Aset
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Sub-kategori
                                                </th>
                                                <th className="px-4 py-2.5">
                                                    Lokasi
                                                </th>
                                                <th className="px-4 py-2.5 text-right">
                                                    Nilai
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[var(--color-border)] bg-white">
                                            {preview.valid_preview.map(
                                                (row) => (
                                                    <tr key={row.row}>
                                                        <td className="px-4 py-2 font-mono text-xs tabular-nums text-[var(--color-text-muted)]">
                                                            {row.row}
                                                        </td>
                                                        <td className="px-4 py-2 font-mono text-xs">
                                                            {row.inventory_code}
                                                        </td>
                                                        <td className="px-4 py-2 font-medium text-[var(--color-text)]">
                                                            {row.name}
                                                        </td>
                                                        <td className="px-4 py-2 text-xs text-[var(--color-text-secondary)]">
                                                            {
                                                                row.subcategory_name
                                                            }
                                                        </td>
                                                        <td className="px-4 py-2 text-xs text-[var(--color-text-secondary)]">
                                                            {row.room_name} (
                                                            {row.unit_name})
                                                        </td>
                                                        <td className="px-4 py-2 text-right text-xs tabular-nums">
                                                            {formatRupiah(
                                                                row.acquisition_value,
                                                            )}
                                                        </td>
                                                    </tr>
                                                ),
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}
                    </Card>
                )}

                {/* History */}
                <Card className="space-y-4 p-6">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Riwayat Impor Terakhir
                    </h2>
                    {history.length === 0 ? (
                        <EmptyState
                            icon={FileSpreadsheet}
                            title="Belum ada riwayat impor"
                            description="Riwayat unggahan Excel dan jumlah baris berhasil/gagal akan tampil di sini."
                        />
                    ) : (
                        <div className="overflow-x-auto rounded-[var(--radius-md)] border border-[var(--color-border)]">
                            <table className="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr className="border-b border-[var(--color-border-strong)] bg-white text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                        <th className="px-4 py-3">Waktu</th>
                                        <th className="px-4 py-3">Berkas</th>
                                        <th className="px-4 py-3">
                                            Pengunggah
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Berhasil / Total
                                        </th>
                                        <th className="px-4 py-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[var(--color-border)]">
                                    {history.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-4 py-3 text-xs text-[var(--color-text-muted)]">
                                                {formatDateTime(
                                                    item.created_at,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-[var(--color-text)]">
                                                {item.original_name || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-[var(--color-text-secondary)]">
                                                {item.uploader_name || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-right text-xs tabular-nums">
                                                {formatNumber(
                                                    item.success_rows,
                                                )}{' '}
                                                /{' '}
                                                {formatNumber(item.total_rows)}
                                                {item.failed_rows > 0 && (
                                                    <span className="ml-1 text-[var(--color-danger)]">
                                                        (
                                                        {formatNumber(
                                                            item.failed_rows,
                                                        )}{' '}
                                                        error)
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <StatusBadge
                                                    type="asset"
                                                    value={item.status}
                                                    label={item.status_label}
                                                    variant={
                                                        item.status ===
                                                        'SELESAI'
                                                            ? 'success'
                                                            : item.status ===
                                                                'GAGAL'
                                                              ? 'danger'
                                                              : 'neutral'
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
