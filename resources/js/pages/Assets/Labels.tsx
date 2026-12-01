import { EmptyState } from '@/components/display/empty-state';
import { TextareaField } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PrintLayout } from '@/layouts/print-layout';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, Printer, QrCode } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface LabelAssetItem {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string;
    unit_code: string;
    qr_url: string;
    qr_svg: string;
    print_count: number;
    is_reprint: boolean;
}

interface LabelsProps {
    assets: LabelAssetItem[];
    format: '50x25' | 'a4';
    organizationName: string;
    hasReprints: boolean;
}

export default function AssetsLabels({
    assets,
    format: initialFormat,
    organizationName,
    hasReprints,
}: LabelsProps) {
    const [format, setFormat] = useState<'50x25' | 'a4'>(initialFormat);

    const form = useForm<{
        asset_ids: number[];
        format: '50x25' | 'a4';
        reason: string;
    }>({
        asset_ids: assets.map((a) => a.id),
        format: initialFormat,
        reason: '',
    });

    const handleFormatChange = (nextFormat: '50x25' | 'a4') => {
        setFormat(nextFormat);
        form.setData('format', nextFormat);
        const ids = assets.map((a) => a.id).join(',');
        router.get(
            route('assets.labels.index'),
            { ids, format: nextFormat },
            { preserveState: true, replace: true },
        );
    };

    const handleRecordAndPrint = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('assets.labels.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setTimeout(() => {
                    window.print();
                }, 100);
            },
        });
    };

    return (
        <PrintLayout
            toolbar={
                <div className="space-y-4">
                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h1 className="text-xl font-semibold text-[var(--color-text)]">
                                Cetak Label QR Aset
                            </h1>
                            <p className="text-xs text-[var(--color-text-muted)]">
                                Hitam-putih ramah printer termal; QR mengarah ke
                                URL profil aset tanpa data nilai perolehan.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button variant="secondary" asChild>
                                <Link href={route('assets.index')}>
                                    <ArrowLeft className="h-4 w-4" />
                                    <span>Kembali</span>
                                </Link>
                            </Button>

                            {/* Format selector pills */}
                            <div className="flex rounded-full border border-[var(--color-border)] bg-white p-0.5">
                                <button
                                    type="button"
                                    onClick={() => handleFormatChange('50x25')}
                                    className={cn(
                                        'rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                                        format === '50x25'
                                            ? 'bg-[var(--color-dark)] text-white'
                                            : 'text-[var(--color-text-secondary)]',
                                    )}
                                >
                                    50×25 mm (Thermal)
                                </button>
                                <button
                                    type="button"
                                    onClick={() => handleFormatChange('a4')}
                                    className={cn(
                                        'rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                                        format === 'a4'
                                            ? 'bg-[var(--color-dark)] text-white'
                                            : 'text-[var(--color-text-secondary)]',
                                    )}
                                >
                                    A4 Grid
                                </button>
                            </div>
                        </div>
                    </div>

                    {assets.length > 0 && (
                        <form
                            onSubmit={handleRecordAndPrint}
                            className="space-y-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-4"
                        >
                            {hasReprints && (
                                <div className="flex items-start gap-2 rounded-[var(--radius-sm)] bg-[var(--color-warning-soft)] p-3 text-xs text-[var(--color-warning)]">
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>
                                        Sebagian atau seluruh aset yang dipilih
                                        sudah pernah dicetak sebelumnya. Sesuai
                                        kebijakan audit, cetak ulang wajib
                                        menyertakan alasan.
                                    </span>
                                </div>
                            )}

                            {hasReprints && (
                                <TextareaField
                                    label="Alasan Cetak Ulang"
                                    name="reason"
                                    value={form.data.reason}
                                    onChange={(e) =>
                                        form.setData('reason', e.target.value)
                                    }
                                    required
                                    placeholder="Contoh: Stiker label lama rusak terkena disinfektan / hilang saat pembersihan"
                                    error={form.errors.reason}
                                />
                            )}

                            <div className="flex items-center justify-between gap-4">
                                <span className="text-xs text-[var(--color-text-secondary)]">
                                    Total:{' '}
                                    <strong className="tabular-nums">
                                        {assets.length}
                                    </strong>{' '}
                                    label siap cetak (
                                    {format === '50x25'
                                        ? 'Ukuran 50 × 25 mm'
                                        : 'Kertas A4 Grid'}
                                    )
                                </span>
                                <Button
                                    type="submit"
                                    variant="primary"
                                    loading={form.processing}
                                >
                                    <Printer className="h-4 w-4" />
                                    <span>Catat & Cetak Label</span>
                                </Button>
                            </div>
                        </form>
                    )}
                </div>
            }
        >
            <Head title="Cetak Label QR" />

            <style>{`
                @media print {
                    @page {
                        size: ${format === '50x25' ? '50mm 25mm' : 'A4 portrait'};
                        margin: ${format === '50x25' ? '0' : '10mm'};
                    }
                    body {
                        background: #ffffff !important;
                    }
                }
            `}</style>

            {assets.length === 0 ? (
                <Card className="p-8">
                    <EmptyState
                        icon={QrCode}
                        title="Belum ada aset dipilih"
                        description="Pilih satu atau beberapa aset dari Daftar Aset lalu klik Cetak Label."
                        action={{
                            label: 'Buka Daftar Aset',
                            onClick: () => router.visit(route('assets.index')),
                        }}
                    />
                </Card>
            ) : format === '50x25' ? (
                <div className="flex flex-wrap gap-4 print:block print:gap-0">
                    {assets.map((asset) => (
                        <div
                            key={asset.id}
                            className="flex h-[25mm] w-[50mm] items-center gap-[2mm] overflow-hidden border border-[var(--color-border-strong)] bg-white p-[2mm] text-black print:break-after-page print:border-0"
                        >
                            <div
                                className="h-[20mm] w-[20mm] shrink-0 [&>svg]:h-full [&>svg]:w-full"
                                dangerouslySetInnerHTML={{
                                    __html: asset.qr_svg,
                                }}
                            />
                            <div className="min-w-0 flex-1 leading-tight">
                                <div className="truncate text-[6.5pt] font-bold uppercase tracking-wide text-black">
                                    {organizationName}
                                </div>
                                <div className="mt-[0.5mm] truncate font-mono text-[7.5pt] font-semibold text-black">
                                    {asset.inventory_code}
                                </div>
                                <div className="mt-[0.5mm] line-clamp-2 text-[7pt] font-medium text-black">
                                    {asset.name}
                                </div>
                                <div className="mt-[0.5mm] truncate text-[6pt] text-black">
                                    {asset.unit_name}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-3 print:gap-0">
                    {assets.map((asset) => (
                        <div
                            key={asset.id}
                            className="flex h-[28mm] items-center gap-[2.5mm] overflow-hidden border border-dashed border-[var(--color-border-strong)] bg-white p-[2.5mm] text-black print:break-inside-avoid print:border-black"
                        >
                            <div
                                className="h-[21mm] w-[21mm] shrink-0 [&>svg]:h-full [&>svg]:w-full"
                                dangerouslySetInnerHTML={{
                                    __html: asset.qr_svg,
                                }}
                            />
                            <div className="min-w-0 flex-1 leading-tight">
                                <div className="truncate text-[7pt] font-bold uppercase tracking-wide text-black">
                                    {organizationName}
                                </div>
                                <div className="mt-[0.5mm] truncate font-mono text-[8pt] font-semibold text-black">
                                    {asset.inventory_code}
                                </div>
                                <div className="mt-[0.5mm] line-clamp-2 text-[7.5pt] font-medium text-black">
                                    {asset.name}
                                </div>
                                <div className="mt-[0.5mm] truncate text-[6.5pt] text-black">
                                    {asset.unit_name}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </PrintLayout>
    );
}
