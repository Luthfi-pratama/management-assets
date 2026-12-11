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
import { ChangeEvent, FormEvent, useMemo, useState } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string | null;
    subcategory_id: number;
    pm_interval_months: number;
    calibration_interval_months: number;
}

interface TemplateOption {
    id: number;
    subcategory_id: number;
    name: string;
    items: Array<{ label: string; type: 'check' | 'text' | 'number' }>;
}

interface RecordFormProps {
    schedule: {
        id: number;
        asset_id: number;
        type: string;
        interval_months: number;
        planned_executor: string;
        vendor_id: number | null;
        checklist_template_id: number | null;
    } | null;
    preselectedAssetId: number | null;
    assets: AssetOption[];
    templates: TemplateOption[];
    vendors: Array<{ value: string; label: string }>;
    options: {
        types: Array<{ value: string; label: string }>;
        executors: Array<{ value: string; label: string }>;
        results: Array<{ value: string; label: string }>;
    };
}

function addMonthsIso(dateStr: string, months: number): string {
    if (!dateStr) return '';
    const d = new Date(`${dateStr}T00:00:00`);
    if (isNaN(d.getTime())) return '';
    d.setMonth(d.getMonth() + months);
    return d.toISOString().slice(0, 10);
}

export default function RecordForm({
    schedule,
    preselectedAssetId,
    assets,
    templates,
    vendors,
    options,
}: RecordFormProps) {
    const today = new Date().toISOString().slice(0, 10);
    const [manualOverride, setManualOverride] = useState(false);

    const { data, setData, post, processing, errors } = useForm<{
        schedule_id: string;
        asset_id: string;
        type: string;
        performed_on: string;
        executor_type: string;
        executor_name: string;
        vendor_id: string;
        result: string;
        certificate_number: string;
        certificate_valid_until: string;
        certificate: File | null;
        checklist_answers: Record<string, string | boolean>;
        cost: number;
        notes: string;
        next_due_on: string;
        next_due_override_reason: string;
    }>({
        schedule_id: schedule ? String(schedule.id) : '',
        asset_id: preselectedAssetId ? String(preselectedAssetId) : '',
        type: schedule?.type || 'PM',
        performed_on: today,
        executor_type: schedule?.planned_executor || 'INTERNAL',
        executor_name: '',
        vendor_id: schedule?.vendor_id ? String(schedule.vendor_id) : '',
        result: 'LULUS',
        certificate_number: '',
        certificate_valid_until: '',
        certificate: null,
        checklist_answers: {},
        cost: 0,
        notes: '',
        next_due_on: '',
        next_due_override_reason: '',
    });

    const selectedAsset = useMemo(
        () => assets.find((a) => String(a.id) === data.asset_id) || null,
        [assets, data.asset_id],
    );

    const activeTemplate = useMemo(() => {
        if (!selectedAsset) return null;
        return (
            templates.find(
                (t) =>
                    schedule?.checklist_template_id === t.id ||
                    t.subcategory_id === selectedAsset.subcategory_id,
            ) || null
        );
    }, [selectedAsset, templates, schedule]);

    const autoNextDue = useMemo(() => {
        if (data.type === 'KALIBRASI' && data.certificate_valid_until) {
            return data.certificate_valid_until;
        }
        const interval =
            schedule?.interval_months ??
            (data.type === 'KALIBRASI'
                ? selectedAsset?.calibration_interval_months || 12
                : selectedAsset?.pm_interval_months || 6);
        return addMonthsIso(data.performed_on, interval);
    }, [
        data.type,
        data.certificate_valid_until,
        data.performed_on,
        schedule,
        selectedAsset,
    ]);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('maintenance.records.store'), {
            forceFormData: true,
        });
    };

    const isCalibration = data.type === 'KALIBRASI';

    return (
        <AppLayout>
            <Head title="Catat Pelaksanaan PM & Kalibrasi" />

            <PageHeader
                title="Catat Pelaksanaan PM / Kalibrasi"
                description="Isi hasil pemeriksaan, checklist, sertifikat kalibrasi, dan jadwal jatuh tempo berikutnya."
                actions={
                    <Button variant="secondary" asChild>
                        <Link
                            href={route('maintenance.index', {
                                tab: 'records',
                            })}
                        >
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-3xl space-y-4 pb-16"
            >
                <FormSection title="1. Informasi Pelaksanaan">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <SelectField
                            name="asset_id"
                            label="Aset"
                            required
                            value={data.asset_id}
                            onValueChange={(v) => setData('asset_id', v)}
                            error={errors.asset_id}
                            options={assets.map((a) => ({
                                value: String(a.id),
                                label: `${a.inventory_code} — ${a.name}`,
                            }))}
                        />
                        <SelectField
                            name="type"
                            label="Jenis Pemeliharaan"
                            required
                            value={data.type}
                            onValueChange={(v) => setData('type', v)}
                            error={errors.type}
                            options={options.types}
                        />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <Field
                            label="Tanggal Pelaksanaan"
                            required
                            error={errors.performed_on}
                        >
                            <input
                                type="date"
                                max={today}
                                className={inputClass(
                                    Boolean(errors.performed_on),
                                )}
                                value={data.performed_on}
                                onChange={(e) =>
                                    setData('performed_on', e.target.value)
                                }
                            />
                        </Field>
                        <SelectField
                            name="executor_type"
                            label="Jenis Pelaksana"
                            required
                            value={data.executor_type}
                            onValueChange={(v) => setData('executor_type', v)}
                            error={errors.executor_type}
                            options={options.executors}
                        />
                        <Field
                            label="Nama Pelaksana"
                            required
                            error={errors.executor_name}
                        >
                            <input
                                type="text"
                                className={inputClass(
                                    Boolean(errors.executor_name),
                                )}
                                value={data.executor_name}
                                onChange={(e) =>
                                    setData('executor_name', e.target.value)
                                }
                                placeholder="Nama teknisi / penguji"
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <SelectField
                            name="result"
                            label="Hasil Pemeriksaan"
                            required
                            value={data.result}
                            onValueChange={(v) => setData('result', v)}
                            error={errors.result}
                            options={options.results}
                        />
                        <SelectField
                            name="vendor_id"
                            label="Vendor / Institusi (Opsional)"
                            value={data.vendor_id}
                            onValueChange={(v) => setData('vendor_id', v)}
                            options={vendors}
                        />
                    </div>
                </FormSection>

                {isCalibration && (
                    <FormSection title="2. Sertifikat Kalibrasi">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <Field
                                label="Nomor Sertifikat"
                                required
                                error={errors.certificate_number}
                            >
                                <input
                                    type="text"
                                    className={inputClass(
                                        Boolean(errors.certificate_number),
                                    )}
                                    value={data.certificate_number}
                                    onChange={(e) =>
                                        setData(
                                            'certificate_number',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Masa Berlaku Sertifikat"
                                error={errors.certificate_valid_until}
                            >
                                <input
                                    type="date"
                                    className={inputClass(
                                        Boolean(errors.certificate_valid_until),
                                    )}
                                    value={data.certificate_valid_until}
                                    onChange={(e) =>
                                        setData(
                                            'certificate_valid_until',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>

                        <Field
                            label="Unggah Sertifikat (PDF/JPG/PNG)"
                            required
                            error={errors.certificate}
                        >
                            <input
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className={inputClass(
                                    Boolean(errors.certificate),
                                )}
                                onChange={(e: ChangeEvent<HTMLInputElement>) =>
                                    setData(
                                        'certificate',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </Field>
                    </FormSection>
                )}

                {activeTemplate && activeTemplate.items.length > 0 && (
                    <FormSection
                        title="Checklist Pemeliharaan"
                        description={`Template: ${activeTemplate.name}`}
                    >
                        <div className="space-y-2.5">
                            {activeTemplate.items.map((item, idx) => (
                                <div
                                    key={idx}
                                    className="flex flex-col justify-between gap-2 rounded-[12px] border border-[var(--color-border)] p-3 sm:flex-row sm:items-center"
                                >
                                    <span className="text-sm text-[var(--color-text)]">
                                        {item.label}
                                    </span>
                                    {item.type === 'check' ? (
                                        <input
                                            type="checkbox"
                                            checked={Boolean(
                                                data.checklist_answers[
                                                    item.label
                                                ],
                                            )}
                                            onChange={(e) =>
                                                setData('checklist_answers', {
                                                    ...data.checklist_answers,
                                                    [item.label]:
                                                        e.target.checked,
                                                })
                                            }
                                        />
                                    ) : (
                                        <input
                                            type={item.type}
                                            className="w-full rounded-[8px] border border-[var(--color-border)] px-3 py-1.5 text-sm sm:w-48"
                                            value={String(
                                                data.checklist_answers[
                                                    item.label
                                                ] ?? '',
                                            )}
                                            onChange={(e) =>
                                                setData('checklist_answers', {
                                                    ...data.checklist_answers,
                                                    [item.label]:
                                                        e.target.value,
                                                })
                                            }
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </FormSection>
                )}

                <FormSection title="Jatuh Tempo Berikutnya & Catatan">
                    <div className="rounded-[12px] bg-[var(--color-surface-muted)] p-3.5 text-sm">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span className="text-[var(--color-text-muted)]">
                                    Jatuh Tempo Terhitung Otomatis:{' '}
                                </span>
                                <span className="font-semibold text-[var(--color-text)]">
                                    {autoNextDue || '-'}
                                </span>
                            </div>
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                onClick={() => {
                                    setManualOverride((v) => !v);
                                    if (!manualOverride) {
                                        setData('next_due_on', autoNextDue);
                                    } else {
                                        setData('next_due_on', '');
                                        setData('next_due_override_reason', '');
                                    }
                                }}
                            >
                                {manualOverride
                                    ? 'Gunakan Otomatis'
                                    : 'Koreksi Manual'}
                            </Button>
                        </div>

                        {manualOverride && (
                            <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <Field
                                    label="Tanggal Jatuh Tempo Manual"
                                    error={errors.next_due_on}
                                >
                                    <input
                                        type="date"
                                        className={inputClass(
                                            Boolean(errors.next_due_on),
                                        )}
                                        value={data.next_due_on}
                                        onChange={(e) =>
                                            setData(
                                                'next_due_on',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Alasan Koreksi Manual"
                                    required
                                    error={errors.next_due_override_reason}
                                >
                                    <input
                                        type="text"
                                        className={inputClass(
                                            Boolean(
                                                errors.next_due_override_reason,
                                            ),
                                        )}
                                        value={data.next_due_override_reason}
                                        onChange={(e) =>
                                            setData(
                                                'next_due_override_reason',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                        )}
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <MoneyField
                            label="Biaya Pelaksanaan"
                            value={data.cost}
                            onValueChange={(val) => setData('cost', val)}
                            error={errors.cost}
                        />
                    </div>

                    <TextareaField
                        name="notes"
                        label="Catatan / Temuan"
                        rows={3}
                        value={data.notes}
                        onChange={(e) => setData('notes', e.target.value)}
                        error={errors.notes}
                    />
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('maintenance.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Hasil'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
