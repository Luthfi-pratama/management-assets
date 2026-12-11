import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import {
    SelectField,
    TextareaField,
    inputClass,
} from '@/components/form/inputs';
import { MoneyField } from '@/components/form/money-field';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { ChangeEvent, FormEvent } from 'react';

interface FormProps {
    contract: {
        id: number;
        number: string;
        vendor_id: string;
        starts_on: string | null;
        ends_on: string | null;
        scope: string;
        value: number;
        notes: string;
        is_active: boolean;
        asset_ids: number[];
    } | null;
    vendors: Array<{ value: string; label: string }>;
    assets: Array<{
        id: number;
        inventory_code: string;
        name: string;
        unit_name: string | null;
    }>;
}

export default function ContractsForm({
    contract,
    vendors,
    assets,
}: FormProps) {
    const isEdit = Boolean(contract);

    const { data, setData, post, put, processing, errors } = useForm<{
        number: string;
        vendor_id: string;
        starts_on: string;
        ends_on: string;
        scope: string;
        value: number;
        notes: string;
        is_active: boolean;
        asset_ids: number[];
        document: File | null;
    }>({
        number: contract?.number || '',
        vendor_id: contract?.vendor_id || '',
        starts_on: contract?.starts_on || new Date().toISOString().slice(0, 10),
        ends_on: contract?.ends_on || '',
        scope: contract?.scope || '',
        value: contract?.value || 0,
        notes: contract?.notes || '',
        is_active: contract?.is_active ?? true,
        asset_ids: contract?.asset_ids || [],
        document: null,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (isEdit && contract) {
            put(route('contracts.update', contract.id));
        } else {
            post(route('contracts.store'), { forceFormData: true });
        }
    };

    return (
        <AppLayout>
            <Head
                title={
                    isEdit
                        ? `Ubah Kontrak ${contract?.number}`
                        : 'Tambah Kontrak'
                }
            />

            <PageHeader
                title={
                    isEdit
                        ? `Ubah Kontrak ${contract?.number}`
                        : 'Tambah Kontrak Servis'
                }
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('contracts.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Daftar Kontrak</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-4xl space-y-4 pb-16"
            >
                <FormSection title="1. Informasi Kontrak">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Nomor Kontrak"
                            required
                            error={errors.number}
                        >
                            <input
                                type="text"
                                className={inputClass(Boolean(errors.number))}
                                value={data.number}
                                onChange={(e) =>
                                    setData('number', e.target.value)
                                }
                            />
                        </Field>
                        <SelectField
                            name="vendor_id"
                            label="Vendor"
                            required
                            value={data.vendor_id}
                            onValueChange={(v) => setData('vendor_id', v)}
                            error={errors.vendor_id}
                            options={vendors}
                        />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <Field
                            label="Tanggal Mulai"
                            required
                            error={errors.starts_on}
                        >
                            <input
                                type="date"
                                className={inputClass(
                                    Boolean(errors.starts_on),
                                )}
                                value={data.starts_on}
                                onChange={(e) =>
                                    setData('starts_on', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Tanggal Berakhir"
                            required
                            error={errors.ends_on}
                        >
                            <input
                                type="date"
                                className={inputClass(Boolean(errors.ends_on))}
                                value={data.ends_on}
                                onChange={(e) =>
                                    setData('ends_on', e.target.value)
                                }
                            />
                        </Field>
                        <MoneyField
                            label="Nilai Kontrak"
                            required
                            value={data.value}
                            onValueChange={(v) => setData('value', v)}
                            error={errors.value}
                        />
                    </div>

                    <TextareaField
                        name="scope"
                        label="Cakupan Pekerjaan"
                        required
                        rows={2}
                        value={data.scope}
                        onChange={(e) => setData('scope', e.target.value)}
                        error={errors.scope}
                    />

                    {!isEdit && (
                        <Field
                            label="Dokumen Kontrak (Opsional)"
                            error={errors.document}
                        >
                            <input
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className={inputClass(Boolean(errors.document))}
                                onChange={(e: ChangeEvent<HTMLInputElement>) =>
                                    setData(
                                        'document',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </Field>
                    )}
                </FormSection>

                <FormSection title="2. Aset yang Dicakup">
                    {errors.asset_ids && (
                        <p className="text-xs text-[var(--color-danger)]">
                            {errors.asset_ids}
                        </p>
                    )}
                    <div className="max-h-64 space-y-1.5 overflow-y-auto rounded-[12px] border border-[var(--color-border)] p-3">
                        {assets.map((a) => {
                            const checked = data.asset_ids.includes(a.id);
                            return (
                                <label
                                    key={a.id}
                                    className="flex cursor-pointer items-center gap-2 rounded-[8px] px-2 py-1.5 text-sm hover:bg-[var(--color-surface-muted)]"
                                >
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
                                    <span className="font-mono text-xs text-[var(--color-text-muted)]">
                                        {a.inventory_code}
                                    </span>
                                    <span className="font-medium text-[var(--color-text)]">
                                        {a.name}
                                    </span>
                                    <span className="text-xs text-[var(--color-text-muted)]">
                                        ({a.unit_name || '-'})
                                    </span>
                                </label>
                            );
                        })}
                    </div>
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('contracts.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Kontrak'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
