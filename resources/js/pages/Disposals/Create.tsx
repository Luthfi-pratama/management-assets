import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import {
    SelectField,
    TextareaField,
    inputClass,
} from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { ChangeEvent, FormEvent, useState } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string | null;
    status: string;
    condition: string;
    acquisition_value: number;
}

interface CreateProps {
    assets: AssetOption[];
    preselectedAssetId: number | null;
    options: {
        reason_types: Array<{ value: string; label: string }>;
    };
}

export default function DisposalsCreate({
    assets,
    preselectedAssetId,
    options,
}: CreateProps) {
    const [onlyDamaged, setOnlyDamaged] = useState(false);

    const { data, setData, post, processing, errors } = useForm<{
        asset_ids: number[];
        reason_type: string;
        description: string;
        attachment: File | null;
    }>({
        asset_ids: preselectedAssetId ? [preselectedAssetId] : [],
        reason_type: 'RUSAK_BERAT',
        description: '',
        attachment: null,
    });

    const visibleAssets = onlyDamaged
        ? assets.filter(
              (a) =>
                  a.condition === 'RUSAK_BERAT' ||
                  a.status === 'TIDAK_LAIK_PAKAI',
          )
        : assets;

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('disposals.store'), { forceFormData: true });
    };

    return (
        <AppLayout>
            <Head title="Buat Usulan Penghapusan" />

            <PageHeader
                title="Buat Draf Usulan Penghapusan"
                description="Pilih aset yang akan diusulkan penghapusan beserta alasan dan lampiran pendukung."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('disposals.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Daftar Usulan</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-4xl space-y-4 pb-16"
            >
                <FormSection title="1. Pilih Aset yang Diusulkan">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-xs text-[var(--color-text-muted)]">
                            {data.asset_ids.length} aset dipilih
                        </span>
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-[var(--color-text-secondary)]">
                            <input
                                type="checkbox"
                                checked={onlyDamaged}
                                onChange={(e) =>
                                    setOnlyDamaged(e.target.checked)
                                }
                            />
                            <span>
                                Tampilkan saran (Rusak Berat / Tidak Laik Pakai)
                            </span>
                        </label>
                    </div>

                    {errors.asset_ids && (
                        <p className="text-xs text-[var(--color-danger)]">
                            {errors.asset_ids}
                        </p>
                    )}

                    <div className="max-h-72 space-y-1.5 overflow-y-auto rounded-[12px] border border-[var(--color-border)] p-3">
                        {visibleAssets.map((a) => {
                            const checked = data.asset_ids.includes(a.id);
                            return (
                                <label
                                    key={a.id}
                                    className="flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-[8px] px-2 py-2 text-sm hover:bg-[var(--color-surface-muted)]"
                                >
                                    <div className="flex items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={(e) => {
                                                if (e.target.checked) {
                                                    setData('asset_ids', [
                                                        ...data.asset_ids,
                                                        a.id,
                                                    ]);
                                                } else {
                                                    setData(
                                                        'asset_ids',
                                                        data.asset_ids.filter(
                                                            (id) => id !== a.id,
                                                        ),
                                                    );
                                                }
                                            }}
                                        />
                                        <div>
                                            <div className="font-medium text-[var(--color-text)]">
                                                {a.name}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {a.inventory_code} •{' '}
                                                {a.unit_name || '-'} •{' '}
                                                {formatRupiah(
                                                    a.acquisition_value,
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <StatusBadge
                                            type="asset"
                                            value={a.status}
                                        />
                                        <StatusBadge
                                            type="condition"
                                            value={a.condition}
                                        />
                                    </div>
                                </label>
                            );
                        })}
                    </div>
                </FormSection>

                <FormSection title="2. Alasan & Lampiran">
                    <SelectField
                        name="reason_type"
                        label="Kategori Alasan"
                        required
                        value={data.reason_type}
                        onValueChange={(v) => setData('reason_type', v)}
                        error={errors.reason_type}
                        options={options.reason_types}
                    />
                    <TextareaField
                        name="description"
                        label="Deskripsi Lengkap Alasan"
                        required
                        rows={3}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        error={errors.description}
                        placeholder="Jelaskan alasan pengusulan penghapusan (minimal 10 karakter)..."
                    />
                    <Field
                        label="Lampiran Foto / Berita Acara (Opsional)"
                        error={errors.attachment}
                    >
                        <input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            className={inputClass(Boolean(errors.attachment))}
                            onChange={(e: ChangeEvent<HTMLInputElement>) =>
                                setData(
                                    'attachment',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                    </Field>
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('disposals.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Draf Usulan'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
