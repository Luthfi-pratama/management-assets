import { DataTable, type Column } from '@/components/data/data-table';
import {
    FilterSelect,
    STATUS_FILTER_OPTIONS,
} from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import {
    SelectField,
    TextareaField,
    ToggleField,
    type Option,
} from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Drawer } from '@/components/ui/drawer';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { Paginator } from '@/types/models';
import { Head, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { FormEvent, useState } from 'react';

type FieldType =
    | 'text'
    | 'email'
    | 'number'
    | 'textarea'
    | 'boolean'
    | 'select'
    | 'checklist';

interface FieldDef {
    name: string;
    label: string;
    type: FieldType;
    required?: boolean;
    options?: Option[];
    help?: string;
    placeholder?: string;
}

interface ChecklistItem {
    label: string;
    type: 'check' | 'text' | 'number';
}

type FieldValue = string | number | boolean | null | ChecklistItem[];

interface Row {
    id: number;
    is_active: boolean | null;
    display: Record<string, string | number | boolean | null>;
    values: Record<string, FieldValue>;
}

interface ResourceMeta {
    key: string;
    label: string;
    singular_label: string;
    fields: FieldDef[];
    columns: Array<{ key: string; label: string }>;
    has_active_flag: boolean;
    can_create: boolean;
}

interface Props {
    resources: Array<{ key: string; label: string }>;
    resource: ResourceMeta;
    rows: Paginator<Row>;
    filters: { q: string; status: string };
    canManage: boolean;
}

const CHECKLIST_TYPES: Option[] = [
    { value: 'check', label: 'Centang (ya/tidak)' },
    { value: 'number', label: 'Angka' },
    { value: 'text', label: 'Teks' },
];

function emptyValues(fields: FieldDef[]): Record<string, FieldValue> {
    return Object.fromEntries(
        fields.map((field) => {
            if (field.type === 'boolean') {
                return [field.name, field.name === 'is_active'];
            }
            if (field.type === 'checklist') {
                return [field.name, [{ label: '', type: 'check' }]];
            }
            return [field.name, ''];
        }),
    );
}

export default function MasterDataIndex({
    resources,
    resource,
    rows,
    filters: initialFilters,
    canManage,
}: Props) {
    const url = route('master-data.index', resource.key);
    const { filters, setFilter } = useFilters(url, initialFilters);
    const [editing, setEditing] = useState<Row | null>(null);
    const [drawerOpen, setDrawerOpen] = useState(false);

    const form = useForm<Record<string, FieldValue>>(
        emptyValues(resource.fields),
    );

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData(emptyValues(resource.fields));
        setDrawerOpen(true);
    };

    const openEdit = (row: Row) => {
        setEditing(row);
        form.clearErrors();
        form.setData({ ...emptyValues(resource.fields), ...row.values });
        setDrawerOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setDrawerOpen(false),
        };
        if (editing) {
            form.put(
                route('master-data.update', [resource.key, editing.id]),
                options,
            );
        } else {
            form.post(route('master-data.store', resource.key), options);
        }
    };

    const [primary, ...rest] = resource.columns;
    const columns: Column<Row>[] = [
        {
            header: primary.label,
            cell: (row) => (
                <div>
                    <div className="font-medium">
                        {row.display[primary.key] ?? '-'}
                    </div>
                    {row.display.code && (
                        <div className="text-xs text-[var(--color-text-muted)]">
                            {row.display.code}
                        </div>
                    )}
                </div>
            ),
        },
        ...rest.map((column) => ({
            header: column.label,
            cell: (row: Row) => (
                <span className="text-[var(--color-text-secondary)]">
                    {row.display[column.key] ?? '-'}
                </span>
            ),
        })),
        ...(resource.has_active_flag
            ? [
                  {
                      header: 'Status',
                      cell: (row: Row) => (
                          <ActiveBadge active={row.is_active} />
                      ),
                  },
              ]
            : []),
        ...(canManage
            ? [
                  {
                      header: '',
                      className: 'w-12 text-right',
                      cell: (row: Row) => (
                          <Button
                              variant="ghost"
                              size="icon"
                              aria-label={`Ubah ${row.display[primary.key]}`}
                              onClick={() => openEdit(row)}
                          >
                              <Pencil className="h-4 w-4" />
                          </Button>
                      ),
                  },
              ]
            : []),
    ];

    return (
        <AppLayout>
            <Head title={`Master Data — ${resource.label}`} />

            <PageHeader
                title="Master Data"
                description={
                    canManage
                        ? 'Kelola data referensi: lokasi, kategori aset, vendor, dan template. Data dinonaktifkan, tidak dihapus.'
                        : 'Data referensi sistem (hanya baca).'
                }
                actions={
                    canManage &&
                    resource.can_create && (
                        <Button variant="primary" onClick={openCreate}>
                            <Plus className="h-4 w-4" />
                            Tambah {resource.singular_label}
                        </Button>
                    )
                }
            />

            <div className="mb-5">
                <PillTabs
                    ariaLabel="Jenis master data"
                    activeKey={resource.key}
                    tabs={resources.map((item) => ({
                        key: item.key,
                        label: item.label,
                        href: route('master-data.index', item.key),
                    }))}
                />
            </div>

            <DataTable
                columns={columns}
                paginator={rows}
                searchPlaceholder={`Cari ${resource.label.toLowerCase()}…`}
                searchValue={filters.q}
                onSearchChange={(value) => setFilter('q', value)}
                filters={
                    resource.has_active_flag && (
                        <FilterSelect
                            label="Filter status"
                            value={filters.status}
                            options={STATUS_FILTER_OPTIONS}
                            onChange={(value) => setFilter('status', value)}
                        />
                    )
                }
                emptyText={`Belum ada data ${resource.label.toLowerCase()}.`}
                mobileCardRender={(row) => (
                    <Card className="flex items-start justify-between gap-3 p-4">
                        <div className="min-w-0 space-y-1">
                            <div className="font-medium text-[var(--color-text)]">
                                {row.display[primary.key]}
                            </div>
                            <div className="text-xs text-[var(--color-text-muted)]">
                                {rest
                                    .map((column) => row.display[column.key])
                                    .filter(
                                        (value) =>
                                            value !== null && value !== '',
                                    )
                                    .join(' · ')}
                            </div>
                            {resource.has_active_flag && (
                                <ActiveBadge active={row.is_active} />
                            )}
                        </div>
                        {canManage && (
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={`Ubah ${row.display[primary.key]}`}
                                onClick={() => openEdit(row)}
                            >
                                <Pencil className="h-4 w-4" />
                            </Button>
                        )}
                    </Card>
                )}
            />

            <Drawer
                open={drawerOpen}
                onOpenChange={setDrawerOpen}
                title={
                    editing
                        ? `Ubah ${resource.singular_label}`
                        : `Tambah ${resource.singular_label}`
                }
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setDrawerOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            variant="primary"
                            type="submit"
                            form="master-data-form"
                            loading={form.processing}
                        >
                            Simpan
                        </Button>
                    </>
                }
            >
                <form
                    id="master-data-form"
                    onSubmit={submit}
                    className="space-y-4"
                >
                    {resource.fields.map((field) => (
                        <DynamicField
                            key={field.name}
                            field={field}
                            value={form.data[field.name]}
                            errors={form.errors as Record<string, string>}
                            onChange={(value) =>
                                form.setData(field.name, value)
                            }
                        />
                    ))}
                </form>
            </Drawer>
        </AppLayout>
    );
}

function ActiveBadge({ active }: { active: boolean | null }) {
    return (
        <StatusBadge
            value={active ? 'ACTIVE' : 'INACTIVE'}
            label={active ? 'Aktif' : 'Nonaktif'}
            variant={active ? 'success' : 'neutral'}
        />
    );
}

interface DynamicFieldProps {
    field: FieldDef;
    value: FieldValue;
    errors: Record<string, string>;
    onChange: (value: FieldValue) => void;
}

function DynamicField({ field, value, errors, onChange }: DynamicFieldProps) {
    const error = errors[field.name];

    switch (field.type) {
        case 'boolean':
            return (
                <ToggleField
                    name={field.name}
                    label={field.label}
                    description={field.help}
                    checked={Boolean(value)}
                    error={error}
                    onCheckedChange={onChange}
                />
            );
        case 'select':
            return (
                <SelectField
                    name={field.name}
                    label={field.label}
                    required={field.required}
                    help={field.help}
                    error={error}
                    options={field.options ?? []}
                    value={value === null ? '' : String(value)}
                    onValueChange={onChange}
                />
            );
        case 'textarea':
            return (
                <TextareaField
                    name={field.name}
                    label={field.label}
                    required={field.required}
                    help={field.help}
                    error={error}
                    placeholder={field.placeholder}
                    value={(value as string | null) ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case 'checklist':
            return (
                <ChecklistEditor
                    label={field.label}
                    items={(value as ChecklistItem[]) ?? []}
                    errors={errors}
                    onChange={onChange}
                />
            );
        default:
            return (
                <div>
                    <Field
                        name={field.name}
                        label={field.label}
                        type={field.type}
                        required={field.required}
                        placeholder={field.placeholder}
                        error={error}
                        value={value === null ? '' : String(value)}
                        onChange={(e) => onChange(e.target.value)}
                    />
                    {field.help && !error && (
                        <p className="mt-1.5 text-xs text-[var(--color-text-muted)]">
                            {field.help}
                        </p>
                    )}
                </div>
            );
    }
}

interface ChecklistEditorProps {
    label: string;
    items: ChecklistItem[];
    errors: Record<string, string>;
    onChange: (items: ChecklistItem[]) => void;
}

function ChecklistEditor({
    label,
    items,
    errors,
    onChange,
}: ChecklistEditorProps) {
    const update = (index: number, patch: Partial<ChecklistItem>) =>
        onChange(
            items.map((item, i) =>
                i === index ? { ...item, ...patch } : item,
            ),
        );

    return (
        <fieldset className="space-y-2">
            <legend className="mb-1.5 text-sm font-medium text-[var(--color-text)]">
                {label}
                <span className="ml-0.5 text-[var(--color-danger)]">*</span>
            </legend>
            {items.map((item, index) => (
                <div
                    key={index}
                    className="space-y-2 rounded-[var(--radius-md)] bg-[var(--color-surface-muted)] p-3"
                >
                    <div className="flex items-center justify-between text-xs font-medium text-[var(--color-text-muted)]">
                        Butir {index + 1}
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label={`Hapus butir ${index + 1}`}
                            onClick={() =>
                                onChange(items.filter((_, i) => i !== index))
                            }
                        >
                            <Trash2 className="h-3.5 w-3.5" />
                        </Button>
                    </div>
                    <Field
                        name={`items-${index}-label`}
                        label="Nama pemeriksaan"
                        value={item.label}
                        error={errors[`items.${index}.label`]}
                        onChange={(e) =>
                            update(index, { label: e.target.value })
                        }
                    />
                    <SelectField
                        name={`items-${index}-type`}
                        label="Jenis isian"
                        options={CHECKLIST_TYPES}
                        value={item.type}
                        error={errors[`items.${index}.type`]}
                        onValueChange={(type) =>
                            update(index, {
                                type: type as ChecklistItem['type'],
                            })
                        }
                    />
                </div>
            ))}
            {errors.items && (
                <p className="text-xs text-[var(--color-danger)]">
                    {errors.items}
                </p>
            )}
            <Button
                variant="secondary"
                size="sm"
                onClick={() =>
                    onChange([...items, { label: '', type: 'check' }])
                }
            >
                <Plus className="h-3.5 w-3.5" />
                Tambah butir
            </Button>
        </fieldset>
    );
}
