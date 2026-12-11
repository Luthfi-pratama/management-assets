import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import { SelectField, inputClass } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_id: number;
    unit_name: string | null;
    subcategory_id: number;
    subcategory_name: string | null;
    pm_interval_months: number | null;
    calibration_interval_months: number | null;
}

interface ScheduleFormProps {
    assets: AssetOption[];
    vendors: Array<{ value: string; label: string }>;
    templates: Array<{ value: string; label: string; subcategory_id: number }>;
    subcategories: Array<{ value: string; label: string }>;
    units: Array<{ value: string; label: string }>;
    options: {
        types: Array<{ value: string; label: string }>;
        executors: Array<{ value: string; label: string }>;
    };
    preselectedAssetId: number | null;
}

export default function ScheduleForm({
    assets,
    vendors,
    templates,
    subcategories,
    units,
    options,
    preselectedAssetId,
}: ScheduleFormProps) {
    const [mode, setMode] = useState<'single' | 'bulk'>('single');
    const [filterSubcat, setFilterSubcat] = useState('');
    const [filterUnit, setFilterUnit] = useState('');

    const singleForm = useForm({
        asset_id: preselectedAssetId ? String(preselectedAssetId) : '',
        type: 'KALIBRASI',
        interval_months: '12',
        next_due_on: new Date().toISOString().slice(0, 10),
        planned_executor: 'INSTITUSI_PENGUJI',
        vendor_id: '',
        checklist_template_id: '',
    });

    const bulkForm = useForm<{
        asset_ids: number[];
        type: string;
        interval_months: string;
        next_due_on: string;
        planned_executor: string;
        vendor_id: string;
        checklist_template_id: string;
    }>({
        asset_ids: [],
        type: 'PM',
        interval_months: '6',
        next_due_on: new Date().toISOString().slice(0, 10),
        planned_executor: 'INTERNAL',
        vendor_id: '',
        checklist_template_id: '',
    });

    const filteredAssets = assets.filter((a) => {
        if (filterSubcat && String(a.subcategory_id) !== filterSubcat) {
            return false;
        }
        if (filterUnit && String(a.unit_id) !== filterUnit) {
            return false;
        }
        return true;
    });

    const handleSingleSubmit = (e: FormEvent) => {
        e.preventDefault();
        singleForm.post(route('maintenance.schedules.store'));
    };

    const handleBulkSubmit = (e: FormEvent) => {
        e.preventDefault();
        bulkForm.post(route('maintenance.schedules.bulk'));
    };

    return (
        <AppLayout>
            <Head title="Atur Jadwal PM & Kalibrasi" />

            <PageHeader
                title="Atur Jadwal PM & Kalibrasi"
                description="Buat jadwal tunggal per aset atau jadwal massal berdasarkan sub-kategori dan unit."
                actions={
                    <Button variant="secondary" asChild>
                        <Link
                            href={route('maintenance.index', {
                                tab: 'schedules',
                            })}
                        >
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                }
            />

            <div className="mb-4 flex gap-2">
                <button
                    type="button"
                    onClick={() => setMode('single')}
                    className={`rounded-full px-4 py-2 text-sm font-medium transition ${
                        mode === 'single'
                            ? 'bg-[var(--color-dark)] text-white'
                            : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'
                    }`}
                >
                    Jadwal Tunggal
                </button>
                <button
                    type="button"
                    onClick={() => setMode('bulk')}
                    className={`rounded-full px-4 py-2 text-sm font-medium transition ${
                        mode === 'bulk'
                            ? 'bg-[var(--color-dark)] text-white'
                            : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'
                    }`}
                >
                    Jadwal Massal
                </button>
            </div>

            {mode === 'single' ? (
                <form
                    onSubmit={handleSingleSubmit}
                    className="mx-auto max-w-3xl space-y-4"
                >
                    <FormSection title="Detail Jadwal Aset">
                        <SelectField
                            name="asset_id"
                            label="Pilih Aset"
                            required
                            value={singleForm.data.asset_id}
                            onValueChange={(v) =>
                                singleForm.setData('asset_id', v)
                            }
                            error={singleForm.errors.asset_id}
                            options={assets.map((a) => ({
                                value: String(a.id),
                                label: `${a.inventory_code} — ${a.name} (${a.unit_name || '-'})`,
                            }))}
                        />

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <SelectField
                                name="type"
                                label="Jenis Pemeliharaan"
                                required
                                value={singleForm.data.type}
                                onValueChange={(v) =>
                                    singleForm.setData('type', v)
                                }
                                error={singleForm.errors.type}
                                options={options.types}
                            />
                            <Field
                                label="Interval (Bulan)"
                                required
                                error={singleForm.errors.interval_months}
                            >
                                <input
                                    type="number"
                                    min={1}
                                    max={120}
                                    className={inputClass(
                                        Boolean(
                                            singleForm.errors.interval_months,
                                        ),
                                    )}
                                    value={singleForm.data.interval_months}
                                    onChange={(e) =>
                                        singleForm.setData(
                                            'interval_months',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <Field
                                label="Tanggal Jatuh Tempo Berikutnya"
                                required
                                error={singleForm.errors.next_due_on}
                            >
                                <input
                                    type="date"
                                    className={inputClass(
                                        Boolean(singleForm.errors.next_due_on),
                                    )}
                                    value={singleForm.data.next_due_on}
                                    onChange={(e) =>
                                        singleForm.setData(
                                            'next_due_on',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <SelectField
                                name="planned_executor"
                                label="Pelaksana Rencana"
                                required
                                value={singleForm.data.planned_executor}
                                onValueChange={(v) =>
                                    singleForm.setData('planned_executor', v)
                                }
                                error={singleForm.errors.planned_executor}
                                options={options.executors}
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <SelectField
                                name="vendor_id"
                                label="Vendor / Institusi (Opsional)"
                                value={singleForm.data.vendor_id}
                                onValueChange={(v) =>
                                    singleForm.setData('vendor_id', v)
                                }
                                options={vendors}
                            />
                            <SelectField
                                name="checklist_template_id"
                                label="Template Checklist PM (Opsional)"
                                value={singleForm.data.checklist_template_id}
                                onValueChange={(v) =>
                                    singleForm.setData(
                                        'checklist_template_id',
                                        v,
                                    )
                                }
                                options={templates}
                            />
                        </div>
                    </FormSection>

                    <div className="flex justify-end gap-2">
                        <Button type="submit" disabled={singleForm.processing}>
                            Simpan Jadwal
                        </Button>
                    </div>
                </form>
            ) : (
                <form
                    onSubmit={handleBulkSubmit}
                    className="mx-auto max-w-4xl space-y-4"
                >
                    <FormSection title="1. Filter & Pilih Aset">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <SelectField
                                name="filter_subcat"
                                label="Filter Sub-kategori"
                                value={filterSubcat}
                                onValueChange={setFilterSubcat}
                                placeholder="Semua Sub-kategori"
                                options={subcategories}
                            />
                            <SelectField
                                name="filter_unit"
                                label="Filter Unit"
                                value={filterUnit}
                                onValueChange={setFilterUnit}
                                placeholder="Semua Unit"
                                options={units}
                            />
                        </div>

                        <div className="flex items-center justify-between pt-2">
                            <span className="text-xs text-[var(--color-text-muted)]">
                                {bulkForm.data.asset_ids.length} aset dipilih
                            </span>
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                onClick={() =>
                                    bulkForm.setData(
                                        'asset_ids',
                                        filteredAssets.map((a) => a.id),
                                    )
                                }
                            >
                                Pilih Semua Tampil ({filteredAssets.length})
                            </Button>
                        </div>

                        <div className="max-h-64 space-y-1.5 overflow-y-auto rounded-[12px] border border-[var(--color-border)] p-3">
                            {filteredAssets.map((a) => {
                                const checked =
                                    bulkForm.data.asset_ids.includes(a.id);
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
                                                    bulkForm.setData(
                                                        'asset_ids',
                                                        [
                                                            ...bulkForm.data
                                                                .asset_ids,
                                                            a.id,
                                                        ],
                                                    );
                                                } else {
                                                    bulkForm.setData(
                                                        'asset_ids',
                                                        bulkForm.data.asset_ids.filter(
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

                    <FormSection title="2. Parameter Jadwal Massal">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <SelectField
                                name="bulk_type"
                                label="Jenis"
                                required
                                value={bulkForm.data.type}
                                onValueChange={(v) =>
                                    bulkForm.setData('type', v)
                                }
                                options={options.types}
                            />
                            <Field label="Interval (Bulan)" required>
                                <input
                                    type="number"
                                    min={1}
                                    max={120}
                                    className={inputClass(false)}
                                    value={bulkForm.data.interval_months}
                                    onChange={(e) =>
                                        bulkForm.setData(
                                            'interval_months',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Jatuh Tempo Pertama" required>
                                <input
                                    type="date"
                                    className={inputClass(false)}
                                    value={bulkForm.data.next_due_on}
                                    onChange={(e) =>
                                        bulkForm.setData(
                                            'next_due_on',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                    </FormSection>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={bulkForm.processing}>
                            Simpan Jadwal Massal
                        </Button>
                    </div>
                </form>
            )}
        </AppLayout>
    );
}
