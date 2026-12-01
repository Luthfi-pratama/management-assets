import { Field } from '@/components/form/field';
import { FileDropzone } from '@/components/form/file-dropzone';
import { FormSection } from '@/components/form/form-section';
import {
    SelectField,
    ToggleField,
    type Option,
} from '@/components/form/inputs';
import { MoneyField } from '@/components/form/money-field';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { FormEvent, useMemo } from 'react';

export interface SubcategoryOption extends Option {
    category_name: string;
    category_code: string;
    default_useful_life_months: number;
    requires_calibration: boolean;
}

export interface RoomOption extends Option {
    unit_id: string;
    unit_name: string;
}

export interface AssetFormOptions {
    subcategories: SubcategoryOption[];
    bmdCodes: Option[];
    brands: Option[];
    rooms: RoomOption[];
    units: Option[];
    fundingSources: Option[];
    vendors: Option[];
    parentAssets: Option[];
    capitalizationThreshold: number;
    codeFormat: string;
}

export interface AssetFormInitialData {
    id?: number;
    inventory_code: string;
    name: string;
    subcategory_id: string;
    bmd_code_id: string;
    brand_id: string;
    model: string;
    serial_number: string;
    room_id: string;
    unit_id: string;
    acquisition_date: string;
    acquisition_value: number;
    residual_value: number;
    useful_life_months: number | string;
    funding_source_id: string;
    contract_number: string;
    vendor_id: string;
    warranty_starts_on: string;
    warranty_ends_on: string;
    permit_number: string;
    risk_class: string;
    requires_calibration: boolean;
    manufacture_year: string;
    parent_asset_id: string;
    photo_url?: string | null;
}

interface AssetFormProps {
    mode: 'create' | 'edit';
    initialData?: AssetFormInitialData;
    formOptions: AssetFormOptions;
    cancelHref: string;
}

const RISK_CLASS_OPTIONS: Option[] = [
    { value: 'Kelas I', label: 'Kelas I (Risiko Rendah)' },
    { value: 'Kelas IIa', label: 'Kelas IIa (Risiko Sedang)' },
    { value: 'Kelas IIb', label: 'Kelas IIb (Risiko Sedang-Tinggi)' },
    { value: 'Kelas III', label: 'Kelas III (Risiko Tinggi)' },
];

export function AssetForm({
    mode,
    initialData,
    formOptions,
    cancelHref,
}: AssetFormProps) {
    const form = useForm<{
        inventory_code: string;
        name: string;
        subcategory_id: string;
        bmd_code_id: string;
        brand_id: string;
        model: string;
        serial_number: string;
        room_id: string;
        unit_id: string;
        acquisition_date: string;
        acquisition_value: number;
        residual_value: number;
        useful_life_months: string | number;
        funding_source_id: string;
        contract_number: string;
        vendor_id: string;
        warranty_starts_on: string;
        warranty_ends_on: string;
        permit_number: string;
        risk_class: string;
        requires_calibration: boolean;
        manufacture_year: string;
        parent_asset_id: string;
        photo: File | null;
    }>({
        inventory_code: initialData?.inventory_code ?? '',
        name: initialData?.name ?? '',
        subcategory_id: initialData?.subcategory_id ?? '',
        bmd_code_id: initialData?.bmd_code_id ?? '',
        brand_id: initialData?.brand_id ?? '',
        model: initialData?.model ?? '',
        serial_number: initialData?.serial_number ?? '',
        room_id: initialData?.room_id ?? '',
        unit_id: initialData?.unit_id ?? '',
        acquisition_date: initialData?.acquisition_date ?? '',
        acquisition_value: initialData?.acquisition_value ?? 0,
        residual_value: initialData?.residual_value ?? 0,
        useful_life_months: initialData?.useful_life_months ?? '',
        funding_source_id: initialData?.funding_source_id ?? '',
        contract_number: initialData?.contract_number ?? '',
        vendor_id: initialData?.vendor_id ?? '',
        warranty_starts_on: initialData?.warranty_starts_on ?? '',
        warranty_ends_on: initialData?.warranty_ends_on ?? '',
        permit_number: initialData?.permit_number ?? '',
        risk_class: initialData?.risk_class ?? '',
        requires_calibration: initialData?.requires_calibration ?? false,
        manufacture_year: initialData?.manufacture_year ?? '',
        parent_asset_id: initialData?.parent_asset_id ?? '',
        photo: null,
    });

    const filteredRooms = useMemo(() => {
        if (!form.data.unit_id) {
            return formOptions.rooms;
        }
        return formOptions.rooms.filter(
            (room) => room.unit_id === form.data.unit_id,
        );
    }, [form.data.unit_id, formOptions.rooms]);

    const selectedSubcategory = useMemo(
        () =>
            formOptions.subcategories.find(
                (item) => item.value === form.data.subcategory_id,
            ),
        [form.data.subcategory_id, formOptions.subcategories],
    );

    const isExtracomptable =
        Number(form.data.acquisition_value) > 0 &&
        Number(form.data.acquisition_value) <
            formOptions.capitalizationThreshold;

    const handleSubcategoryChange = (value: string) => {
        const sub = formOptions.subcategories.find(
            (item) => item.value === value,
        );

        form.setData((current) => ({
            ...current,
            subcategory_id: value,
            useful_life_months:
                sub && mode === 'create'
                    ? sub.default_useful_life_months
                    : current.useful_life_months ||
                      sub?.default_useful_life_months ||
                      '',
            requires_calibration: sub
                ? sub.requires_calibration
                : current.requires_calibration,
        }));
    };

    const handleRoomChange = (roomId: string) => {
        const room = formOptions.rooms.find((r) => r.value === roomId);
        form.setData((current) => ({
            ...current,
            room_id: roomId,
            unit_id: room ? room.unit_id : current.unit_id,
        }));
    };

    const handleUnitChange = (unitId: string) => {
        const currentRoom = formOptions.rooms.find(
            (r) => r.value === form.data.room_id,
        );
        const keepRoom =
            currentRoom && (unitId === '' || currentRoom.unit_id === unitId);

        form.setData((current) => ({
            ...current,
            unit_id: unitId,
            room_id: keepRoom ? current.room_id : '',
        }));
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();

        if (mode === 'create') {
            form.post(route('assets.store'), {
                forceFormData: true,
            });
            return;
        }

        if (!initialData?.id) return;

        router.post(
            route('assets.update', initialData.id),
            {
                ...form.data,
                _method: 'put',
            },
            {
                forceFormData: true,
                onError: (errors) => {
                    Object.entries(errors).forEach(([key, msg]) => {
                        form.setError(
                            key as keyof typeof form.data,
                            msg as string,
                        );
                    });
                },
            },
        );
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6 pb-20">
            <FormSection
                title="1. Identitas Aset"
                description="Informasi utama untuk identifikasi dan klasifikasi barang."
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Kode Inventaris"
                        name="inventory_code"
                        value={form.data.inventory_code}
                        onChange={(e) =>
                            form.setData('inventory_code', e.target.value)
                        }
                        required={mode === 'edit'}
                        placeholder={
                            mode === 'create'
                                ? `Kosongkan untuk otomatis (${formOptions.codeFormat})`
                                : ''
                        }
                        error={form.errors.inventory_code}
                    />
                    <Field
                        label="Nama Aset"
                        name="name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                        placeholder="Contoh: Patient Monitor ICU Bed 1"
                        error={form.errors.name}
                    />
                    <SelectField
                        label="Sub-kategori Aset"
                        name="subcategory_id"
                        value={form.data.subcategory_id}
                        onValueChange={handleSubcategoryChange}
                        options={formOptions.subcategories}
                        required
                        help={
                            selectedSubcategory
                                ? `Kategori: ${selectedSubcategory.category_name}`
                                : undefined
                        }
                        error={form.errors.subcategory_id}
                    />
                    <SelectField
                        label="Kode Barang BMD"
                        name="bmd_code_id"
                        value={form.data.bmd_code_id}
                        onValueChange={(v) => form.setData('bmd_code_id', v)}
                        options={formOptions.bmdCodes}
                        required
                        error={form.errors.bmd_code_id}
                    />
                    <SelectField
                        label="Merek"
                        name="brand_id"
                        value={form.data.brand_id}
                        onValueChange={(v) => form.setData('brand_id', v)}
                        options={formOptions.brands}
                        required
                        error={form.errors.brand_id}
                    />
                    <Field
                        label="Tipe / Model"
                        name="model"
                        value={form.data.model}
                        onChange={(e) => form.setData('model', e.target.value)}
                        required
                        placeholder="Contoh: IntelliVue MP50"
                        error={form.errors.model}
                    />
                    <Field
                        label="Nomor Seri"
                        name="serial_number"
                        value={form.data.serial_number}
                        onChange={(e) =>
                            form.setData('serial_number', e.target.value)
                        }
                        required
                        placeholder="Harus unik untuk merek yang sama"
                        error={form.errors.serial_number}
                    />
                    <Field
                        label="Tahun Pembuatan"
                        name="manufacture_year"
                        type="number"
                        min={1950}
                        max={new Date().getFullYear()}
                        value={form.data.manufacture_year}
                        onChange={(e) =>
                            form.setData('manufacture_year', e.target.value)
                        }
                        placeholder="Opsional (mis. 2025)"
                        error={form.errors.manufacture_year}
                    />
                </div>
                <SelectField
                    label="Aset Induk (Opsional)"
                    name="parent_asset_id"
                    value={form.data.parent_asset_id}
                    onValueChange={(v) => form.setData('parent_asset_id', v)}
                    options={formOptions.parentAssets}
                    placeholder="Tidak ada (berdiri sendiri)"
                    help="Isi jika aset ini merupakan komponen dari aset lain (mis. probe USG)."
                    error={form.errors.parent_asset_id}
                />
            </FormSection>

            <FormSection
                title="2. Lokasi & Penanggung Jawab"
                description="Memilih ruangan otomatis menetapkan unit penanggung jawab."
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <SelectField
                        label="Unit Penanggung Jawab"
                        name="unit_id"
                        value={form.data.unit_id}
                        onValueChange={handleUnitChange}
                        options={formOptions.units}
                        required
                        error={form.errors.unit_id}
                    />
                    <SelectField
                        label="Ruangan Saat Ini"
                        name="room_id"
                        value={form.data.room_id}
                        onValueChange={handleRoomChange}
                        options={filteredRooms}
                        required
                        error={form.errors.room_id}
                    />
                </div>
            </FormSection>

            <FormSection
                title="3. Perolehan & Nilai"
                description="Data keuangan untuk pengelompokan kapitalisasi dan penyusutan."
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Tanggal Perolehan"
                        name="acquisition_date"
                        type="date"
                        value={form.data.acquisition_date}
                        onChange={(e) =>
                            form.setData('acquisition_date', e.target.value)
                        }
                        required
                        error={form.errors.acquisition_date}
                    />
                    <SelectField
                        label="Sumber Dana"
                        name="funding_source_id"
                        value={form.data.funding_source_id}
                        onValueChange={(v) =>
                            form.setData('funding_source_id', v)
                        }
                        options={formOptions.fundingSources}
                        required
                        error={form.errors.funding_source_id}
                    />
                    <MoneyField
                        label="Nilai Perolehan"
                        value={form.data.acquisition_value}
                        onValueChange={(v) =>
                            form.setData('acquisition_value', v)
                        }
                        required
                        error={form.errors.acquisition_value}
                    />
                    <MoneyField
                        label="Nilai Residu (Opsional)"
                        value={form.data.residual_value}
                        onValueChange={(v) => form.setData('residual_value', v)}
                        error={form.errors.residual_value}
                    />
                    <Field
                        label="Umur Ekonomis (Bulan)"
                        name="useful_life_months"
                        type="number"
                        min={1}
                        max={600}
                        value={form.data.useful_life_months}
                        onChange={(e) =>
                            form.setData('useful_life_months', e.target.value)
                        }
                        placeholder="Default dari sub-kategori"
                        error={form.errors.useful_life_months}
                    />
                </div>

                {isExtracomptable && (
                    <div className="flex items-start gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-info-soft)] p-3 text-xs text-[var(--color-info)]">
                        <Info className="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            Nilai perolehan di bawah batas kapitalisasi (
                            {formatRupiah(formOptions.capitalizationThreshold)}
                            ). Aset ini akan otomatis ditandai sebagai{' '}
                            <strong>Ekstrakomptabel</strong>.
                        </span>
                    </div>
                )}
            </FormSection>

            <FormSection
                title="4. Teknis & Kalibrasi"
                description="Parameter regulasi alat kesehatan dan kewajiban kalibrasi berkala."
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Nomor Izin Edar (AKL / AKD)"
                        name="permit_number"
                        value={form.data.permit_number}
                        onChange={(e) =>
                            form.setData('permit_number', e.target.value)
                        }
                        placeholder="Opsional untuk alat kesehatan"
                        error={form.errors.permit_number}
                    />
                    <SelectField
                        label="Kelas Risiko"
                        name="risk_class"
                        value={form.data.risk_class}
                        onValueChange={(v) => form.setData('risk_class', v)}
                        options={RISK_CLASS_OPTIONS}
                        placeholder="Pilih kelas risiko (opsional)"
                        error={form.errors.risk_class}
                    />
                </div>
                <ToggleField
                    label="Wajib Kalibrasi Berkala"
                    name="requires_calibration"
                    description="Jika aktif, alat yang melewati jadwal kalibrasi akan otomatis ditandai tidak laik pakai."
                    checked={form.data.requires_calibration}
                    onCheckedChange={(checked) =>
                        form.setData('requires_calibration', checked)
                    }
                    error={form.errors.requires_calibration}
                />
            </FormSection>

            <FormSection
                title="5. Garansi & Kontrak Pengadaan"
                description="Informasi vendor dan masa berlaku garansi untuk referensi teknisi."
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <SelectField
                        label="Vendor / Penyedia"
                        name="vendor_id"
                        value={form.data.vendor_id}
                        onValueChange={(v) => form.setData('vendor_id', v)}
                        options={formOptions.vendors}
                        placeholder="Pilih vendor (opsional)"
                        error={form.errors.vendor_id}
                    />
                    <Field
                        label="Nomor Kontrak / BAST"
                        name="contract_number"
                        value={form.data.contract_number}
                        onChange={(e) =>
                            form.setData('contract_number', e.target.value)
                        }
                        placeholder="Opsional"
                        error={form.errors.contract_number}
                    />
                    <Field
                        label="Garansi Mulai"
                        name="warranty_starts_on"
                        type="date"
                        value={form.data.warranty_starts_on}
                        onChange={(e) =>
                            form.setData('warranty_starts_on', e.target.value)
                        }
                        error={form.errors.warranty_starts_on}
                    />
                    <Field
                        label="Garansi Berakhir"
                        name="warranty_ends_on"
                        type="date"
                        value={form.data.warranty_ends_on}
                        onChange={(e) =>
                            form.setData('warranty_ends_on', e.target.value)
                        }
                        error={form.errors.warranty_ends_on}
                    />
                </div>
            </FormSection>

            <FormSection
                title="6. Foto Aset"
                description="Unggah foto utama perangkat (JPG/PNG, maksimal 10 MB). Dokumen BAST/manual lainnya dapat diunggah di halaman detail."
            >
                {initialData?.photo_url && (
                    <div className="flex items-center gap-4">
                        <img
                            src={initialData.photo_url}
                            alt={initialData.name}
                            className="h-20 w-20 rounded-[var(--radius-md)] border border-[var(--color-border)] object-cover"
                        />
                        <span className="text-xs text-[var(--color-text-muted)]">
                            Foto saat ini. Unggah foto baru di bawah untuk
                            menggantinya.
                        </span>
                    </div>
                )}
                <FileDropzone
                    accept="image/jpeg,image/png"
                    maxSizeMb={10}
                    multiple={false}
                    label="Pilih foto aset atau seret ke sini"
                    description="Format JPG atau PNG, maksimal 10 MB"
                    onFilesSelected={(files) =>
                        form.setData('photo', files[0] ?? null)
                    }
                />
                {form.errors.photo && (
                    <p className="text-xs text-[var(--color-danger)]">
                        {form.errors.photo}
                    </p>
                )}
            </FormSection>

            {/* Sticky bottom action bar */}
            <div className="sticky bottom-0 z-20 -mx-4 flex items-center justify-end gap-2 border-t border-[var(--color-border)] bg-white/95 px-4 py-3 backdrop-blur-sm sm:mx-0 sm:rounded-[var(--radius-lg)] sm:border sm:px-6">
                <Button variant="secondary" asChild>
                    <Link href={cancelHref}>Batal</Link>
                </Button>
                <Button
                    type="submit"
                    variant="primary"
                    loading={form.processing}
                >
                    {mode === 'create'
                        ? 'Simpan sebagai Draf'
                        : 'Simpan Perubahan'}
                </Button>
            </div>
        </form>
    );
}
