import { PageHeader } from '@/components/display/page-header';
import { FormSection } from '@/components/form/form-section';
import { SelectField, TextareaField } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Camera, CheckCircle2 } from 'lucide-react';
import { ChangeEvent, FormEvent } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string | null;
    room_name: string | null;
    status: string;
    technician_field: string | null;
    technician_field_label: string | null;
}

interface ActiveTicketInfo {
    id: number;
    number: string;
    status: string;
    status_label: string;
}

interface CreateProps {
    assets: AssetOption[];
    selectedAsset: AssetOption | null;
    activeTicket: ActiveTicketInfo | null;
    options: {
        urgencies: Array<{ value: string; label: string }>;
        usabilities: Array<{ value: string; label: string }>;
    };
}

const URGENCY_STYLES: Record<
    string,
    { border: string; bg: string; desc: string }
> = {
    RENDAH: {
        border: 'border-[var(--color-border-strong)]',
        bg: 'bg-[var(--color-neutral-soft)] text-[var(--color-neutral)]',
        desc: 'Gangguan minor, tidak menghambat layanan',
    },
    SEDANG: {
        border: 'border-[var(--color-info)]',
        bg: 'bg-[var(--color-info-soft)] text-[var(--color-info)]',
        desc: 'Perlu perbaikan, masih ada cadangan/alternatif',
    },
    TINGGI: {
        border: 'border-[var(--color-warning)]',
        bg: 'bg-[var(--color-warning-soft)] text-[var(--color-warning)]',
        desc: 'Mengganggu pelayanan unit, perlu penanganan cepat',
    },
    KRITIS: {
        border: 'border-[var(--color-danger)]',
        bg: 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]',
        desc: 'Darurat / membahayakan pasien — respon 24/7',
    },
};

export default function TicketsCreate({
    assets,
    selectedAsset,
    activeTicket,
    options,
}: CreateProps) {
    const { data, setData, post, processing, errors } = useForm<{
        asset_id: string;
        urgency: string;
        usability: string;
        symptom: string;
        photo: File | null;
        force: boolean;
    }>({
        asset_id: selectedAsset ? String(selectedAsset.id) : '',
        urgency: 'SEDANG',
        usability: 'TERBATAS',
        symptom: '',
        photo: null,
        force: false,
    });

    const currentAsset =
        selectedAsset && String(selectedAsset.id) === data.asset_id
            ? selectedAsset
            : assets.find((a) => String(a.id) === data.asset_id) || null;

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('tickets.store'), {
            forceFormData: true,
        });
    };

    const handleForceSubmit = () => {
        router.post(
            route('tickets.store'),
            {
                ...data,
                force: true,
            },
            { forceFormData: true },
        );
    };

    return (
        <AppLayout>
            <Head title="Laporkan Kerusakan" />

            <PageHeader
                title="Laporkan Kerusakan Aset"
                description="Formulir cepat pelaporan kerusakan alat untuk diteruskan ke teknisi terkait."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('tickets.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Daftar Tiket</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-3xl space-y-4 pb-20"
            >
                {(activeTicket ||
                    (errors as Record<string, string>).duplicate_ticket) && (
                    <Card className="border-[var(--color-warning)] bg-[var(--color-warning-soft)] p-4">
                        <div className="flex items-start gap-3">
                            <AlertTriangle className="mt-0.5 h-5 w-5 flex-shrink-0 text-[var(--color-warning)]" />
                            <div className="flex-1 text-sm text-[var(--color-text)]">
                                <div className="font-semibold">
                                    Aset ini sudah memiliki tiket aktif
                                </div>
                                <p className="mt-1 text-xs text-[var(--color-text-secondary)]">
                                    {(errors as Record<string, string>)
                                        .duplicate_ticket ||
                                        `Tiket ${activeTicket?.number} (${activeTicket?.status_label}) masih aktif pada aset ini.`}
                                </p>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {activeTicket && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            asChild
                                        >
                                            <Link
                                                href={route(
                                                    'tickets.show',
                                                    activeTicket.id,
                                                )}
                                            >
                                                Lihat Tiket Aktif
                                            </Link>
                                        </Button>
                                    )}
                                    <Button
                                        type="button"
                                        size="sm"
                                        onClick={handleForceSubmit}
                                    >
                                        <CheckCircle2 className="h-4 w-4" />
                                        <span>Tetap Buat Tiket Baru</span>
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </Card>
                )}

                <FormSection
                    title="1. Pilih Aset"
                    description="Aset otomatis terisi jika Anda memindai QR dari halaman aset."
                >
                    <SelectField
                        name="asset_id"
                        label="Aset yang Bermasalah"
                        required
                        value={data.asset_id}
                        onValueChange={(val) => setData('asset_id', val)}
                        error={errors.asset_id}
                        placeholder="Pilih aset berdasarkan nama atau kode inventaris"
                        options={assets.map((asset) => ({
                            value: String(asset.id),
                            label: `${asset.inventory_code} — ${asset.name} (${asset.unit_name || '-'})`,
                        }))}
                    />

                    {currentAsset && (
                        <div className="rounded-[12px] bg-[var(--color-surface-muted)] p-3 text-xs text-[var(--color-text-secondary)]">
                            <div className="font-semibold text-[var(--color-text)]">
                                {currentAsset.name} (
                                {currentAsset.inventory_code})
                            </div>
                            <div className="mt-1">
                                Unit: {currentAsset.unit_name || '-'} • Ruangan:{' '}
                                {currentAsset.room_name || '-'} • Bidang
                                Teknisi:{' '}
                                <span className="font-semibold">
                                    {currentAsset.technician_field_label || '-'}
                                </span>
                            </div>
                        </div>
                    )}
                </FormSection>

                <FormSection
                    title="2. Tingkat Urgensi & Kelayakan Pakai"
                    description="Pilih tingkat urgensi untuk menentukan prioritas SLA dan status alat."
                >
                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Tingkat Urgensi{' '}
                            <span className="text-[var(--color-danger)]">
                                *
                            </span>
                        </label>
                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            {options.urgencies.map((u) => {
                                const active = data.urgency === u.value;
                                const style =
                                    URGENCY_STYLES[u.value] ||
                                    URGENCY_STYLES.SEDANG;
                                return (
                                    <button
                                        key={u.value}
                                        type="button"
                                        onClick={() =>
                                            setData('urgency', u.value)
                                        }
                                        className={cn(
                                            'flex flex-col items-start rounded-[12px] border p-3.5 text-left transition',
                                            active
                                                ? `${style.border} ${style.bg} ring-2 ring-[var(--color-accent-soft)]`
                                                : 'border-[var(--color-border)] bg-white hover:bg-[var(--color-surface-muted)]',
                                        )}
                                    >
                                        <span className="text-sm font-semibold">
                                            {u.label}
                                        </span>
                                        <span className="mt-1 text-xs opacity-85">
                                            {style.desc}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                        {errors.urgency && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {errors.urgency}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Apakah alat masih bisa dipakai?{' '}
                            <span className="text-[var(--color-danger)]">
                                *
                            </span>
                        </label>
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            {options.usabilities.map((opt) => {
                                const active = data.usability === opt.value;
                                return (
                                    <button
                                        key={opt.value}
                                        type="button"
                                        onClick={() =>
                                            setData('usability', opt.value)
                                        }
                                        className={cn(
                                            'rounded-[12px] border px-3 py-2.5 text-left text-sm font-medium transition',
                                            active
                                                ? 'border-[var(--color-dark)] bg-[var(--color-dark)] text-white'
                                                : 'border-[var(--color-border)] bg-white text-[var(--color-text)] hover:bg-[var(--color-surface-muted)]',
                                        )}
                                    >
                                        {opt.label}
                                    </button>
                                );
                            })}
                        </div>
                        {errors.usability && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {errors.usability}
                            </p>
                        )}
                    </div>
                </FormSection>

                <FormSection
                    title="3. Detail Gejala & Foto"
                    description="Jelaskan keluhan/kerusakan secara ringkas dan jelas (minimal 10 karakter)."
                >
                    <TextareaField
                        name="symptom"
                        label="Gejala Kerusakan"
                        required
                        rows={4}
                        value={data.symptom}
                        onChange={(e) => setData('symptom', e.target.value)}
                        error={errors.symptom}
                        placeholder="Contoh: Layar berkedip dan alarm berbunyi terus saat dinyalakan..."
                    />

                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Foto Kerusakan (Opsional)
                        </label>
                        <label className="flex cursor-pointer items-center justify-center gap-2 rounded-[12px] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-surface-muted)] px-4 py-4 text-sm font-medium text-[var(--color-text-secondary)] hover:bg-[var(--color-neutral-soft)]">
                            <Camera className="h-4 w-4" />
                            <span>
                                {data.photo
                                    ? data.photo.name
                                    : 'Ambil Foto atau Pilih Gambar (maks. 10 MB)'}
                            </span>
                            <input
                                type="file"
                                accept="image/*"
                                capture="environment"
                                className="hidden"
                                onChange={(e: ChangeEvent<HTMLInputElement>) =>
                                    setData(
                                        'photo',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </label>
                        {errors.photo && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {errors.photo}
                            </p>
                        )}
                    </div>
                </FormSection>

                <div className="flex items-center justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('tickets.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Mengirim...' : 'Kirim Laporan Kerusakan'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
