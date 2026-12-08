import { type AssetFormOptions } from '@/components/assets/AssetForm';
import { EmptyState } from '@/components/display/empty-state';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import { FileDropzone } from '@/components/form/file-dropzone';
import { FormSection } from '@/components/form/form-section';
import {
    SelectField,
    TextareaField,
    ToggleField,
} from '@/components/form/inputs';
import { MoneyField } from '@/components/form/money-field';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Drawer } from '@/components/ui/drawer';
import { formatRupiah } from '@/lib/format';
import { Link, router } from '@inertiajs/react';
import { Boxes, Plus, Search, Trash2 } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';

export interface DraftAssetOption {
    id: number;
    value: string;
    inventory_code: string;
    name: string;
    subcategory_name: string;
    category_name: string;
    brand_model: string;
    room_name: string;
    unit_name: string;
    requires_function_test: boolean;
    acquisition_value: number;
}

export interface ReceiptFormOptions extends AssetFormOptions {
    draftAssets: DraftAssetOption[];
}

export interface InlineNewAsset {
    temp_id: string;
    inventory_code: string;
    name: string;
    subcategory_id: string;
    bmd_code_id: string;
    brand_id: string;
    model: string;
    serial_number: string;
    room_id: string;
    unit_id: string;
    acquisition_value: number;
    permit_number: string;
    risk_class: string;
    requires_calibration: boolean;
}

export interface ReceiptInitialData {
    id?: number;
    bast_number: string;
    received_on: string;
    vendor_id: string;
    funding_source_id: string;
    contract_number: string;
    notes: string;
    existing_asset_ids: string[];
}

interface ReceiptFormProps {
    mode: 'create' | 'edit';
    initialData?: ReceiptInitialData;
    formOptions: ReceiptFormOptions;
    cancelHref: string;
}

const RISK_CLASS_OPTIONS = [
    { value: 'Kelas I', label: 'Kelas I (Risiko Rendah)' },
    { value: 'Kelas IIa', label: 'Kelas IIa (Risiko Sedang)' },
    { value: 'Kelas IIb', label: 'Kelas IIb (Risiko Sedang-Tinggi)' },
    { value: 'Kelas III', label: 'Kelas III (Risiko Tinggi)' },
];

const emptyNewAsset = (): InlineNewAsset => ({
    temp_id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    inventory_code: '',
    name: '',
    subcategory_id: '',
    bmd_code_id: '',
    brand_id: '',
    model: '',
    serial_number: '',
    room_id: '',
    unit_id: '',
    acquisition_value: 0,
    permit_number: '',
    risk_class: '',
    requires_calibration: false,
});

export function ReceiptForm({
    mode,
    initialData,
    formOptions,
    cancelHref,
}: ReceiptFormProps) {
    const [bastNumber, setBastNumber] = useState(
        initialData?.bast_number ?? '',
    );
    const [receivedOn, setReceivedOn] = useState(
        initialData?.received_on ?? new Date().toISOString().slice(0, 10),
    );
    const [vendorId, setVendorId] = useState(initialData?.vendor_id ?? '');
    const [fundingSourceId, setFundingSourceId] = useState(
        initialData?.funding_source_id ?? '',
    );
    const [contractNumber, setContractNumber] = useState(
        initialData?.contract_number ?? '',
    );
    const [notes, setNotes] = useState(initialData?.notes ?? '');
    const [bastFile, setBastFile] = useState<File | null>(null);
    const [existingAssetIds, setExistingAssetIds] = useState<string[]>(
        initialData?.existing_asset_ids ?? [],
    );
    const [newAssets, setNewAssets] = useState<InlineNewAsset[]>([]);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    // Drawers
    const [pickDrawerOpen, setPickDrawerOpen] = useState(false);
    const [draftSearch, setDraftSearch] = useState('');
    const [newDrawerOpen, setNewDrawerOpen] = useState(false);
    const [draftNewAsset, setDraftNewAsset] =
        useState<InlineNewAsset>(emptyNewAsset());
    const [inlineError, setInlineError] = useState<string | null>(null);

    const selectedExistingAssets = useMemo(
        () =>
            formOptions.draftAssets.filter((a) =>
                existingAssetIds.includes(a.value),
            ),
        [formOptions.draftAssets, existingAssetIds],
    );

    const filteredDraftChoices = useMemo(() => {
        const q = draftSearch.trim().toLowerCase();
        return formOptions.draftAssets.filter((asset) => {
            if (!q) return true;
            return (
                asset.name.toLowerCase().includes(q) ||
                asset.inventory_code.toLowerCase().includes(q) ||
                asset.unit_name.toLowerCase().includes(q)
            );
        });
    }, [formOptions.draftAssets, draftSearch]);

    const filteredNewAssetRooms = useMemo(() => {
        if (!draftNewAsset.unit_id) return formOptions.rooms;
        return formOptions.rooms.filter(
            (r) => r.unit_id === draftNewAsset.unit_id,
        );
    }, [draftNewAsset.unit_id, formOptions.rooms]);

    const handleNewAssetSubcategoryChange = (subId: string) => {
        const sub = formOptions.subcategories.find((s) => s.value === subId);
        setDraftNewAsset((prev) => ({
            ...prev,
            subcategory_id: subId,
            requires_calibration: sub ? sub.requires_calibration : false,
        }));
    };

    const handleNewAssetRoomChange = (roomId: string) => {
        const room = formOptions.rooms.find((r) => r.value === roomId);
        setDraftNewAsset((prev) => ({
            ...prev,
            room_id: roomId,
            unit_id: room ? room.unit_id : prev.unit_id,
        }));
    };

    const handleNewAssetUnitChange = (unitId: string) => {
        const currRoom = formOptions.rooms.find(
            (r) => r.value === draftNewAsset.room_id,
        );
        const keepRoom =
            currRoom && (unitId === '' || currRoom.unit_id === unitId);
        setDraftNewAsset((prev) => ({
            ...prev,
            unit_id: unitId,
            room_id: keepRoom ? prev.room_id : '',
        }));
    };

    const toggleExistingAsset = (idValue: string) => {
        setExistingAssetIds((prev) =>
            prev.includes(idValue)
                ? prev.filter((item) => item !== idValue)
                : [...prev, idValue],
        );
    };

    const handleAddInlineAsset = () => {
        if (
            !draftNewAsset.name.trim() ||
            !draftNewAsset.subcategory_id ||
            !draftNewAsset.bmd_code_id ||
            !draftNewAsset.brand_id ||
            !draftNewAsset.model.trim() ||
            !draftNewAsset.serial_number.trim() ||
            !draftNewAsset.room_id ||
            !draftNewAsset.unit_id
        ) {
            setInlineError(
                'Lengkapi seluruh kolom bertanda bintang (*) sebelum menambahkan aset.',
            );
            return;
        }

        setInlineError(null);
        setNewAssets((prev) => [...prev, draftNewAsset]);
        setDraftNewAsset(emptyNewAsset());
        setNewDrawerOpen(false);
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setProcessing(true);
        setErrors({});

        const payload = {
            bast_number: bastNumber,
            received_on: receivedOn,
            vendor_id: vendorId,
            funding_source_id: fundingSourceId,
            contract_number: contractNumber,
            notes,
            bast_file: bastFile,
            existing_asset_ids: existingAssetIds,
            new_assets: newAssets.map((item) => ({
                inventory_code: item.inventory_code,
                name: item.name,
                subcategory_id: item.subcategory_id,
                bmd_code_id: item.bmd_code_id,
                brand_id: item.brand_id,
                model: item.model,
                serial_number: item.serial_number,
                room_id: item.room_id,
                unit_id: item.unit_id,
                acquisition_value: item.acquisition_value,
                permit_number: item.permit_number,
                risk_class: item.risk_class,
                requires_calibration: item.requires_calibration,
            })),
        };

        if (mode === 'create') {
            router.post(route('receipts.store'), payload, {
                forceFormData: true,
                onError: (err) => setErrors(err),
                onFinish: () => setProcessing(false),
            });
            return;
        }

        if (!initialData?.id) return;

        router.post(
            route('receipts.update', initialData.id),
            { ...payload, _method: 'put' },
            {
                forceFormData: true,
                onError: (err) => setErrors(err),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <>
            <form onSubmit={handleSubmit} className="space-y-6 pb-20">
                <FormSection
                    title="1. Informasi BAST & Pengadaan"
                    description="Catat nomor BAST, tanggal terima, vendor, dan dokumen pendukung."
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Nomor BAST"
                            name="bast_number"
                            value={bastNumber}
                            onChange={(e) => setBastNumber(e.target.value)}
                            required
                            placeholder="Contoh: BAST/014/RSUD/2026"
                            error={errors.bast_number}
                        />
                        <Field
                            label="Tanggal Diterima"
                            name="received_on"
                            type="date"
                            value={receivedOn}
                            onChange={(e) => setReceivedOn(e.target.value)}
                            required
                            error={errors.received_on}
                        />
                        <SelectField
                            label="Vendor / Penyedia"
                            name="vendor_id"
                            value={vendorId}
                            onValueChange={setVendorId}
                            options={formOptions.vendors}
                            required
                            error={errors.vendor_id}
                        />
                        <SelectField
                            label="Sumber Dana"
                            name="funding_source_id"
                            value={fundingSourceId}
                            onValueChange={setFundingSourceId}
                            options={formOptions.fundingSources}
                            required
                            error={errors.funding_source_id}
                        />
                        <Field
                            label="Nomor Kontrak / SPK"
                            name="contract_number"
                            value={contractNumber}
                            onChange={(e) => setContractNumber(e.target.value)}
                            placeholder="Opsional"
                            error={errors.contract_number}
                        />
                    </div>
                    <TextareaField
                        label="Catatan Penerimaan"
                        name="notes"
                        value={notes}
                        onChange={(e) => setNotes(e.target.value)}
                        placeholder="Keterangan tambahan mengenai kondisi pengiriman atau kelengkapan..."
                        error={errors.notes}
                    />
                    <div className="space-y-1.5">
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Dokumen BAST (Opsional)
                        </label>
                        <FileDropzone
                            accept="application/pdf,image/jpeg,image/png"
                            maxSizeMb={10}
                            multiple={false}
                            label="Unggah salinan BAST (PDF, JPG, atau PNG)"
                            description="Maksimal 10 MB; dapat juga ditambahkan di halaman detail"
                            onFilesSelected={(files) =>
                                setBastFile(files[0] ?? null)
                            }
                        />
                        {errors.bast_file && (
                            <p className="text-xs text-[var(--color-danger)]">
                                {errors.bast_file}
                            </p>
                        )}
                    </div>
                </FormSection>

                <FormSection
                    title="2. Daftar Item Aset Diterima"
                    description="Pilih aset draf yang sudah dicatat atau tambahkan aset baru langsung dari form ini."
                >
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => setPickDrawerOpen(true)}
                        >
                            <Search className="h-4 w-4" />
                            <span>Pilih Aset Draf</span>
                        </Button>
                        <Button
                            variant="primary"
                            size="sm"
                            onClick={() => {
                                setInlineError(null);
                                setNewDrawerOpen(true);
                            }}
                        >
                            <Plus className="h-4 w-4" />
                            <span>Tambah Aset Baru</span>
                        </Button>
                    </div>

                    {(errors.items || errors.existing_asset_ids) && (
                        <p className="text-xs text-[var(--color-danger)]">
                            {errors.items || errors.existing_asset_ids}
                        </p>
                    )}

                    {selectedExistingAssets.length === 0 &&
                    newAssets.length === 0 ? (
                        <EmptyState
                            icon={Boxes}
                            title="Belum ada aset dalam penerimaan"
                            description="Gunakan tombol 'Pilih Aset Draf' atau 'Tambah Aset Baru' di atas untuk memasukkan aset."
                        />
                    ) : (
                        <div className="divide-y divide-[var(--color-border)] rounded-[var(--radius-md)] border border-[var(--color-border)]">
                            {selectedExistingAssets.map((asset) => (
                                <div
                                    key={`existing-${asset.id}`}
                                    className="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center"
                                >
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-medium text-[var(--color-text)]">
                                                {asset.name}
                                            </span>
                                            <span className="font-mono text-xs text-[var(--color-text-muted)]">
                                                {asset.inventory_code}
                                            </span>
                                            {asset.requires_function_test && (
                                                <StatusBadge
                                                    type="asset"
                                                    value="UJI_FUNGSI"
                                                    label="Wajib Uji Fungsi"
                                                    variant="warning"
                                                />
                                            )}
                                        </div>
                                        <div className="text-xs text-[var(--color-text-muted)]">
                                            {asset.subcategory_name} •{' '}
                                            {asset.room_name} ({asset.unit_name}
                                            ) •{' '}
                                            <span className="tabular-nums">
                                                {formatRupiah(
                                                    asset.acquisition_value,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Hapus ${asset.name}`}
                                        onClick={() =>
                                            toggleExistingAsset(asset.value)
                                        }
                                    >
                                        <Trash2 className="h-4 w-4 text-[var(--color-danger)]" />
                                    </Button>
                                </div>
                            ))}

                            {newAssets.map((item, idx) => {
                                const sub = formOptions.subcategories.find(
                                    (s) => s.value === item.subcategory_id,
                                );
                                const room = formOptions.rooms.find(
                                    (r) => r.value === item.room_id,
                                );
                                const needsTest =
                                    sub?.category_code === 'MEDIS' ||
                                    item.requires_calibration;
                                const rowError = Object.entries(errors).find(
                                    ([key]) =>
                                        key.startsWith(`new_assets.${idx}.`),
                                )?.[1];

                                return (
                                    <div
                                        key={item.temp_id}
                                        className="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-medium text-[var(--color-text)]">
                                                    {item.name}
                                                </span>
                                                <StatusBadge
                                                    type="asset"
                                                    value="NEW"
                                                    label="Aset Baru"
                                                    variant="info"
                                                />
                                                {needsTest && (
                                                    <StatusBadge
                                                        type="asset"
                                                        value="UJI_FUNGSI"
                                                        label="Wajib Uji Fungsi"
                                                        variant="warning"
                                                    />
                                                )}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {sub?.label} • {item.model} (SN:{' '}
                                                {item.serial_number}) •{' '}
                                                {room?.label} •{' '}
                                                <span className="tabular-nums">
                                                    {formatRupiah(
                                                        item.acquisition_value,
                                                    )}
                                                </span>
                                            </div>
                                            {rowError && (
                                                <p className="text-xs text-[var(--color-danger)]">
                                                    {rowError}
                                                </p>
                                            )}
                                        </div>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            aria-label={`Hapus ${item.name}`}
                                            onClick={() =>
                                                setNewAssets((prev) =>
                                                    prev.filter(
                                                        (n) =>
                                                            n.temp_id !==
                                                            item.temp_id,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 className="h-4 w-4 text-[var(--color-danger)]" />
                                        </Button>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </FormSection>

                <div className="sticky bottom-0 z-20 -mx-4 flex items-center justify-end gap-2 border-t border-[var(--color-border)] bg-white/95 px-4 py-3 backdrop-blur-sm sm:mx-0 sm:rounded-[var(--radius-lg)] sm:border sm:px-6">
                    <Button variant="secondary" asChild>
                        <Link href={cancelHref}>Batal</Link>
                    </Button>
                    <Button
                        type="submit"
                        variant="primary"
                        loading={processing}
                    >
                        {mode === 'create'
                            ? 'Simpan Penerimaan (Draf)'
                            : 'Simpan Perubahan'}
                    </Button>
                </div>
            </form>

            {/* Drawer 1: Pick Existing Draft Assets */}
            <Drawer
                open={pickDrawerOpen}
                onOpenChange={setPickDrawerOpen}
                title="Pilih Aset Berstatus Draf"
                description="Pilih aset draf yang belum masuk dalam dokumen penerimaan lain."
                footer={
                    <Button
                        variant="primary"
                        onClick={() => setPickDrawerOpen(false)}
                    >
                        Selesai ({existingAssetIds.length} dipilih)
                    </Button>
                }
            >
                <div className="space-y-4">
                    <Field
                        label="Cari Aset Draf"
                        name="draft_search"
                        icon={Search}
                        value={draftSearch}
                        onChange={(e) => setDraftSearch(e.target.value)}
                        placeholder="Ketik nama, kode, atau unit..."
                    />
                    {filteredDraftChoices.length === 0 ? (
                        <p className="py-6 text-center text-sm text-[var(--color-text-muted)]">
                            Tidak ada aset berstatus Draf yang tersedia.
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {filteredDraftChoices.map((asset) => {
                                const checked = existingAssetIds.includes(
                                    asset.value,
                                );
                                return (
                                    <label
                                        key={asset.id}
                                        className="flex cursor-pointer items-start gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] p-3 hover:bg-[var(--color-surface-muted)]"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={() =>
                                                toggleExistingAsset(asset.value)
                                            }
                                            className="mt-1 h-4 w-4 rounded border-[var(--color-border-strong)] text-[var(--color-accent)]"
                                        />
                                        <div className="min-w-0 flex-1 space-y-0.5">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <span className="text-sm font-medium text-[var(--color-text)]">
                                                    {asset.name}
                                                </span>
                                                {asset.requires_function_test && (
                                                    <StatusBadge
                                                        type="asset"
                                                        value="UJI_FUNGSI"
                                                        label="Medis"
                                                        variant="warning"
                                                    />
                                                )}
                                            </div>
                                            <div className="font-mono text-xs text-[var(--color-text-muted)]">
                                                {asset.inventory_code} •{' '}
                                                {asset.room_name} (
                                                {asset.unit_name})
                                            </div>
                                        </div>
                                    </label>
                                );
                            })}
                        </div>
                    )}
                </div>
            </Drawer>

            {/* Drawer 2: Add New Asset Inline */}
            <Drawer
                open={newDrawerOpen}
                onOpenChange={setNewDrawerOpen}
                title="Tambah Aset Baru ke BAST"
                description="Aset akan dibuat otomatis berstatus Draf saat penerimaan disimpan."
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setNewDrawerOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            variant="primary"
                            onClick={handleAddInlineAsset}
                        >
                            Tambahkan ke Daftar
                        </Button>
                    </>
                }
            >
                <div className="space-y-4">
                    {inlineError && (
                        <Card className="border-[var(--color-danger)] bg-[var(--color-danger-soft)] p-3 text-xs text-[var(--color-danger)]">
                            {inlineError}
                        </Card>
                    )}

                    <Field
                        label="Nama Aset"
                        name="inline_name"
                        value={draftNewAsset.name}
                        onChange={(e) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                name: e.target.value,
                            }))
                        }
                        required
                        placeholder="Contoh: Patient Monitor ICU"
                    />
                    <Field
                        label="Kode Inventaris (Opsional)"
                        name="inline_inventory_code"
                        value={draftNewAsset.inventory_code}
                        onChange={(e) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                inventory_code: e.target.value,
                            }))
                        }
                        placeholder="Kosongkan untuk kode otomatis"
                    />
                    <SelectField
                        label="Sub-kategori Aset"
                        name="inline_subcategory_id"
                        value={draftNewAsset.subcategory_id}
                        onValueChange={handleNewAssetSubcategoryChange}
                        options={formOptions.subcategories}
                        required
                    />
                    <SelectField
                        label="Kode Barang BMD"
                        name="inline_bmd_code_id"
                        value={draftNewAsset.bmd_code_id}
                        onValueChange={(v) =>
                            setDraftNewAsset((p) => ({ ...p, bmd_code_id: v }))
                        }
                        options={formOptions.bmdCodes}
                        required
                    />
                    <SelectField
                        label="Merek"
                        name="inline_brand_id"
                        value={draftNewAsset.brand_id}
                        onValueChange={(v) =>
                            setDraftNewAsset((p) => ({ ...p, brand_id: v }))
                        }
                        options={formOptions.brands}
                        required
                    />
                    <Field
                        label="Tipe / Model"
                        name="inline_model"
                        value={draftNewAsset.model}
                        onChange={(e) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                model: e.target.value,
                            }))
                        }
                        required
                    />
                    <Field
                        label="Nomor Seri"
                        name="inline_serial_number"
                        value={draftNewAsset.serial_number}
                        onChange={(e) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                serial_number: e.target.value,
                            }))
                        }
                        required
                    />
                    <SelectField
                        label="Unit Tujuan"
                        name="inline_unit_id"
                        value={draftNewAsset.unit_id}
                        onValueChange={handleNewAssetUnitChange}
                        options={formOptions.units}
                        required
                    />
                    <SelectField
                        label="Ruangan Penempatan"
                        name="inline_room_id"
                        value={draftNewAsset.room_id}
                        onValueChange={handleNewAssetRoomChange}
                        options={filteredNewAssetRooms}
                        required
                    />
                    <MoneyField
                        label="Nilai Perolehan"
                        value={draftNewAsset.acquisition_value}
                        onValueChange={(v) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                acquisition_value: v,
                            }))
                        }
                        required
                    />
                    <Field
                        label="Nomor Izin Edar (AKL/AKD)"
                        name="inline_permit_number"
                        value={draftNewAsset.permit_number}
                        onChange={(e) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                permit_number: e.target.value,
                            }))
                        }
                    />
                    <SelectField
                        label="Kelas Risiko"
                        name="inline_risk_class"
                        value={draftNewAsset.risk_class}
                        onValueChange={(v) =>
                            setDraftNewAsset((p) => ({ ...p, risk_class: v }))
                        }
                        options={RISK_CLASS_OPTIONS}
                        placeholder="Opsional"
                    />
                    <ToggleField
                        label="Wajib Kalibrasi Berkala"
                        name="inline_requires_calibration"
                        checked={draftNewAsset.requires_calibration}
                        onCheckedChange={(checked) =>
                            setDraftNewAsset((p) => ({
                                ...p,
                                requires_calibration: checked,
                            }))
                        }
                    />
                </div>
            </Drawer>
        </>
    );
}
