import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import { CheckboxGroup, SelectField } from '@/components/form/inputs';
import { MoneyField } from '@/components/form/money-field';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { FormEvent, useMemo } from 'react';

type SettingType =
    | 'string'
    | 'integer'
    | 'money'
    | 'integer_list'
    | 'enum'
    | 'sla'
    | 'work_hours';

interface Definition {
    key: string;
    group: string;
    label: string;
    type: SettingType;
    help?: string;
    options?: Record<string, string>;
}

type SlaTargets = Record<
    string,
    { response_min: number; resolve_hours: number }
>;
type WorkHours = { start: string; end: string; days: number[] };

type SettingValue =
    string | number | boolean | null | number[] | SlaTargets | WorkHours;
/** Dotted keys nest at most one level: `{ ticket: { sla: … } }`. */
type SettingsData = Record<string, SettingValue | Record<string, SettingValue>>;

interface Props {
    definitions: Definition[];
    values: Record<string, SettingValue>;
    sessionTimeoutMinutes: number;
}

const URGENCIES = [
    { key: 'KRITIS', label: 'Kritis' },
    { key: 'TINGGI', label: 'Tinggi' },
    { key: 'SEDANG', label: 'Sedang' },
    { key: 'RENDAH', label: 'Rendah' },
];

const WEEKDAYS = [
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
    { value: 7, label: 'Minggu' },
];

/** Dotted keys ("ticket.sla") become a nested object, matching the request rules. */
function toNested(values: Record<string, SettingValue>): SettingsData {
    const nested: SettingsData = {};
    for (const [key, value] of Object.entries(values)) {
        const parts = key.split('.');
        let node = nested;
        parts.slice(0, -1).forEach((part) => {
            node[part] = (node[part] as Record<string, SettingValue>) ?? {};
            node = node[part] as SettingsData;
        });
        node[parts[parts.length - 1]] = value;
    }
    return nested;
}

function getPath(data: SettingsData, key: string): unknown {
    return key
        .split('.')
        .reduce<unknown>(
            (node, part) => (node as Record<string, unknown>)?.[part],
            data,
        );
}

function setPath(
    data: SettingsData,
    key: string,
    value: SettingValue,
): SettingsData {
    const clone = structuredClone(data);
    const parts = key.split('.');
    let node = clone;
    parts.slice(0, -1).forEach((part) => {
        node[part] = {
            ...((node[part] as Record<string, SettingValue>) ?? {}),
        };
        node = node[part] as SettingsData;
    });
    node[parts[parts.length - 1]] = value;
    return clone;
}

export default function SettingsEdit({
    definitions,
    values,
    sessionTimeoutMinutes,
}: Props) {
    const form = useForm<SettingsData>(toNested(values));
    const errors = form.errors as Record<string, string>;

    const groups = useMemo(() => {
        const map = new Map<string, Definition[]>();
        definitions.forEach((definition) => {
            map.set(definition.group, [
                ...(map.get(definition.group) ?? []),
                definition,
            ]);
        });
        return [...map.entries()];
    }, [definitions]);

    const value = (key: string) => getPath(form.data, key);
    const update = (key: string, next: SettingValue) =>
        form.setData(setPath(form.data, key, next));

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(route('settings.update'), { preserveScroll: true });
    };

    const renderField = (definition: Definition) => {
        const { key, label, help, type } = definition;
        const error = errors[key];

        switch (type) {
            case 'money':
                return (
                    <div key={key} className="space-y-1.5">
                        <MoneyField
                            label={label}
                            required
                            value={Number(value(key) ?? 0)}
                            onValueChange={(next) => update(key, next)}
                            error={error}
                        />
                        {help && !error && <Help text={help} />}
                    </div>
                );
            case 'integer':
                return (
                    <div key={key}>
                        <Field
                            name={key}
                            label={label}
                            type="number"
                            min={1}
                            required
                            value={String(value(key) ?? '')}
                            error={error}
                            onChange={(e) => update(key, e.target.value)}
                        />
                        {help && !error && <Help text={help} />}
                    </div>
                );
            case 'integer_list':
                return (
                    <div key={key}>
                        <Field
                            name={key}
                            label={label}
                            required
                            value={((value(key) as number[]) ?? []).join(', ')}
                            error={
                                error ??
                                errors[`${key}.0`] ??
                                errors[`${key}.1`]
                            }
                            onChange={(e) =>
                                update(
                                    key,
                                    e.target.value
                                        .split(',')
                                        .map((part) => part.trim())
                                        .filter(Boolean)
                                        .map(Number),
                                )
                            }
                        />
                        {help && !error && <Help text={help} />}
                    </div>
                );
            case 'enum':
                return (
                    <SelectField
                        key={key}
                        name={key}
                        label={label}
                        required
                        help={help}
                        error={error}
                        options={Object.entries(definition.options ?? {}).map(
                            ([optionValue, optionLabel]) => ({
                                value: optionValue,
                                label: optionLabel,
                            }),
                        )}
                        value={String(value(key) ?? '')}
                        onValueChange={(next) => update(key, next)}
                    />
                );
            case 'sla':
                return (
                    <SlaEditor
                        key={key}
                        label={label}
                        targets={(value(key) as SlaTargets) ?? {}}
                        errors={errors}
                        errorPrefix={key}
                        onChange={(next) => update(key, next)}
                    />
                );
            case 'work_hours': {
                const hours = (value(key) as WorkHours) ?? {
                    start: '',
                    end: '',
                    days: [],
                };
                return (
                    <div key={key} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                name={`${key}.start`}
                                label="Jam mulai"
                                type="time"
                                required
                                value={hours.start}
                                error={errors[`${key}.start`]}
                                onChange={(e) =>
                                    update(key, {
                                        ...hours,
                                        start: e.target.value,
                                    })
                                }
                            />
                            <Field
                                name={`${key}.end`}
                                label="Jam selesai"
                                type="time"
                                required
                                value={hours.end}
                                error={errors[`${key}.end`]}
                                onChange={(e) =>
                                    update(key, {
                                        ...hours,
                                        end: e.target.value,
                                    })
                                }
                            />
                        </div>
                        <CheckboxGroup
                            name={`${key}-days`}
                            label="Hari kerja"
                            required
                            options={WEEKDAYS}
                            value={hours.days}
                            error={errors[`${key}.days`]}
                            onValueChange={(days) =>
                                update(key, {
                                    ...hours,
                                    days: (days as number[]).sort(
                                        (a, b) => a - b,
                                    ),
                                })
                            }
                        />
                    </div>
                );
            }
            default:
                return (
                    <div key={key}>
                        <Field
                            name={key}
                            label={label}
                            value={String(value(key) ?? '')}
                            error={error}
                            onChange={(e) => update(key, e.target.value)}
                        />
                        {help && !error && <Help text={help} />}
                    </div>
                );
        }
    };

    return (
        <AppLayout>
            <Head title="Konfigurasi Sistem" />

            <PageHeader
                title="Konfigurasi Sistem"
                description="Parameter yang dipakai seluruh modul. Perubahan berlaku segera dan tercatat di audit log."
            />

            <form onSubmit={submit} className="max-w-3xl space-y-6 pb-24">
                {groups.map(([group, items]) => (
                    <FormSection key={group} title={group}>
                        {items.map(renderField)}
                        {group === 'Keamanan' && (
                            <div className="flex items-start gap-2 rounded-[var(--radius-md)] bg-[var(--color-info-soft)] p-3 text-xs text-[var(--color-info)]">
                                <Info className="mt-0.5 h-4 w-4 shrink-0" />
                                <span>
                                    Batas waktu sesi saat ini{' '}
                                    <b>{sessionTimeoutMinutes} menit</b> tidak
                                    aktif. Nilai ini diatur oleh administrator
                                    server melalui <code>SESSION_LIFETIME</code>{' '}
                                    di berkas <code>.env</code>.
                                </span>
                            </div>
                        )}
                    </FormSection>
                ))}

                <div className="sticky bottom-16 z-10 flex justify-end gap-2 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-3 sm:bottom-4">
                    <Button
                        variant="secondary"
                        disabled={!form.isDirty}
                        onClick={() => form.reset()}
                    >
                        Batalkan perubahan
                    </Button>
                    <Button
                        variant="primary"
                        type="submit"
                        loading={form.processing}
                        disabled={!form.isDirty}
                    >
                        Simpan konfigurasi
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}

function Help({ text }: { text: string }) {
    return (
        <p className="mt-1.5 text-xs text-[var(--color-text-muted)]">{text}</p>
    );
}

interface SlaEditorProps {
    label: string;
    targets: SlaTargets;
    errors: Record<string, string>;
    errorPrefix: string;
    onChange: (targets: SlaTargets) => void;
}

function SlaEditor({
    label,
    targets,
    errors,
    errorPrefix,
    onChange,
}: SlaEditorProps) {
    const set = (
        urgency: string,
        field: 'response_min' | 'resolve_hours',
        raw: string,
    ) =>
        onChange({
            ...targets,
            [urgency]: {
                ...targets[urgency],
                [field]: raw === '' ? 0 : Number(raw),
            },
        });

    return (
        <fieldset className="space-y-2">
            <legend className="mb-1.5 text-sm font-medium text-[var(--color-text)]">
                {label}
            </legend>
            <div className="overflow-hidden rounded-[var(--radius-md)] border border-[var(--color-border)]">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-[var(--color-border-strong)] text-left text-xs uppercase tracking-wider text-[var(--color-text-muted)]">
                            <th className="px-3 py-2 font-medium">Urgensi</th>
                            <th className="px-3 py-2 font-medium">
                                Respons (menit)
                            </th>
                            <th className="px-3 py-2 font-medium">
                                Selesai (jam)
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[var(--color-border)]">
                        {URGENCIES.map((urgency) => (
                            <tr key={urgency.key}>
                                <td className="px-3 py-2 font-medium">
                                    {urgency.label}
                                </td>
                                {(
                                    ['response_min', 'resolve_hours'] as const
                                ).map((field) => {
                                    const errorKey = `${errorPrefix}.${urgency.key}.${field}`;
                                    return (
                                        <td key={field} className="px-3 py-2">
                                            <input
                                                type="number"
                                                min={1}
                                                aria-label={`${urgency.label} ${field === 'response_min' ? 'respons' : 'selesai'}`}
                                                aria-invalid={
                                                    errors[errorKey]
                                                        ? true
                                                        : undefined
                                                }
                                                value={
                                                    targets[urgency.key]?.[
                                                        field
                                                    ] ?? ''
                                                }
                                                onChange={(e) =>
                                                    set(
                                                        urgency.key,
                                                        field,
                                                        e.target.value,
                                                    )
                                                }
                                                className="h-9 w-full rounded-[var(--radius-sm)] border border-[var(--color-border)] px-2 tabular-nums focus:border-[var(--color-accent)] focus:outline-none focus:ring-[3px] focus:ring-[var(--color-accent-soft)] aria-[invalid=true]:border-[var(--color-danger)]"
                                            />
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="text-xs text-[var(--color-text-muted)]">
                Urgensi Kritis dihitung 24 jam; urgensi lain dihitung pada jam
                kerja.
            </p>
        </fieldset>
    );
}
