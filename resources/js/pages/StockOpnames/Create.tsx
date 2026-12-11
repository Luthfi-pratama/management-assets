import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import { inputClass } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { FormEvent } from 'react';

interface OptionItem {
    value: number;
    label: string;
}

interface CreateProps {
    units: OptionItem[];
    rooms: OptionItem[];
    categories: OptionItem[];
}

export default function StockOpnamesCreate({ units, categories }: CreateProps) {
    const today = new Date().toISOString().slice(0, 10);

    const { data, setData, post, processing, errors } = useForm<{
        name: string;
        period_start: string;
        period_end: string;
        unit_ids: number[];
        category_ids: number[];
    }>({
        name: '',
        period_start: today,
        period_end: today,
        unit_ids: [],
        category_ids: [],
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('stock-opnames.store'));
    };

    const toggleId = (field: 'unit_ids' | 'category_ids', id: number) => {
        const current = data[field];
        if (current.includes(id)) {
            setData(
                field,
                current.filter((x) => x !== id),
            );
        } else {
            setData(field, [...current, id]);
        }
    };

    return (
        <AppLayout>
            <Head title="Buat Sesi Stock Opname" />

            <PageHeader
                title="Buat Sesi Stock Opname"
                description="Tentukan nama sesi, periode pelaksanaan, dan cakupan unit/kategori aset."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('stock-opnames.index')}>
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
                <FormSection title="1. Informasi Sesi">
                    <Field label="Nama Sesi" required error={errors.name}>
                        <input
                            type="text"
                            className={inputClass(Boolean(errors.name))}
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Contoh: Stock Opname ICU Semester II 2026"
                        />
                    </Field>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Tanggal Mulai"
                            required
                            error={errors.period_start}
                        >
                            <input
                                type="date"
                                className={inputClass(
                                    Boolean(errors.period_start),
                                )}
                                value={data.period_start}
                                onChange={(e) =>
                                    setData('period_start', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Tanggal Selesai"
                            required
                            error={errors.period_end}
                        >
                            <input
                                type="date"
                                className={inputClass(
                                    Boolean(errors.period_end),
                                )}
                                value={data.period_end}
                                onChange={(e) =>
                                    setData('period_end', e.target.value)
                                }
                            />
                        </Field>
                    </div>
                </FormSection>

                <FormSection
                    title="2. Cakupan (Opsional)"
                    description="Kosongkan untuk mencakup seluruh unit atau kategori."
                >
                    <div>
                        <div className="mb-2 text-sm font-medium text-[var(--color-text)]">
                            Unit
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {units.map((u) => {
                                const active = data.unit_ids.includes(u.value);
                                return (
                                    <button
                                        key={u.value}
                                        type="button"
                                        onClick={() =>
                                            toggleId('unit_ids', u.value)
                                        }
                                        className={`rounded-full border px-3 py-1.5 text-xs font-medium transition ${
                                            active
                                                ? 'border-[var(--color-dark)] bg-[var(--color-dark)] text-white'
                                                : 'border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'
                                        }`}
                                    >
                                        {u.label}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div>
                        <div className="mb-2 text-sm font-medium text-[var(--color-text)]">
                            Kategori Aset
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {categories.map((c) => {
                                const active = data.category_ids.includes(
                                    c.value,
                                );
                                return (
                                    <button
                                        key={c.value}
                                        type="button"
                                        onClick={() =>
                                            toggleId('category_ids', c.value)
                                        }
                                        className={`rounded-full border px-3 py-1.5 text-xs font-medium transition ${
                                            active
                                                ? 'border-[var(--color-dark)] bg-[var(--color-dark)] text-white'
                                                : 'border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'
                                        }`}
                                    >
                                        {c.label}
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('stock-opnames.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Draf Sesi'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
