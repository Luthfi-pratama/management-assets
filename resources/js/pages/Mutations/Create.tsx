import { PageHeader } from '@/components/display/page-header';
import { FormSection } from '@/components/form/form-section';
import { SelectField, TextareaField } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_id: number;
    unit_name: string | null;
    room_id: number;
    room_name: string | null;
}

interface BuildingNode {
    id: number;
    name: string;
    floors: Array<{
        id: number;
        name: string;
        rooms: Array<{
            id: number;
            name: string;
            unit_id: number;
            unit_name: string | null;
        }>;
    }>;
}

interface CreateProps {
    assets: AssetOption[];
    buildings: BuildingNode[];
    reasonTemplates: string[];
    preselectedAssetId: number | null;
}

export default function MutationsCreate({
    assets,
    buildings,
    reasonTemplates,
    preselectedAssetId,
}: CreateProps) {
    const [buildingId, setBuildingId] = useState('');
    const [floorId, setFloorId] = useState('');

    const { data, setData, post, processing, errors } = useForm({
        asset_id: preselectedAssetId ? String(preselectedAssetId) : '',
        to_room_id: '',
        reason: '',
    });

    const selectedBuilding = useMemo(
        () => buildings.find((b) => String(b.id) === buildingId) || null,
        [buildings, buildingId],
    );
    const floors = useMemo(
        () => selectedBuilding?.floors ?? [],
        [selectedBuilding],
    );
    const selectedFloor = useMemo(
        () => floors.find((f) => String(f.id) === floorId) || null,
        [floors, floorId],
    );
    const rooms = selectedFloor?.rooms ?? [];

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('mutations.store'));
    };

    return (
        <AppLayout>
            <Head title="Ajukan Mutasi Aset" />

            <PageHeader
                title="Ajukan Mutasi Permanen"
                description="Pilih aset Siap Pakai dan ruangan tujuan pemindahan."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('mutations.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Daftar Mutasi</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-3xl space-y-4 pb-16"
            >
                <FormSection title="1. Aset & Tujuan">
                    <SelectField
                        name="asset_id"
                        label="Aset yang Dimutasi"
                        required
                        value={data.asset_id}
                        onValueChange={(v) => setData('asset_id', v)}
                        error={errors.asset_id}
                        options={assets.map((a) => ({
                            value: String(a.id),
                            label: `${a.inventory_code} — ${a.name} (${a.room_name || '-'} / ${a.unit_name || '-'})`,
                        }))}
                    />

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <SelectField
                            name="building_id"
                            label="Gedung Tujuan"
                            value={buildingId}
                            onValueChange={(v) => {
                                setBuildingId(v);
                                setFloorId('');
                                setData('to_room_id', '');
                            }}
                            options={buildings.map((b) => ({
                                value: String(b.id),
                                label: b.name,
                            }))}
                        />
                        <SelectField
                            name="floor_id"
                            label="Lantai Tujuan"
                            value={floorId}
                            onValueChange={(v) => {
                                setFloorId(v);
                                setData('to_room_id', '');
                            }}
                            options={floors.map((f) => ({
                                value: String(f.id),
                                label: f.name,
                            }))}
                        />
                        <SelectField
                            name="to_room_id"
                            label="Ruangan Tujuan"
                            required
                            value={data.to_room_id}
                            onValueChange={(v) => setData('to_room_id', v)}
                            error={errors.to_room_id}
                            options={rooms.map((r) => ({
                                value: String(r.id),
                                label: `${r.name} (${r.unit_name || '-'})`,
                            }))}
                        />
                    </div>
                </FormSection>

                <FormSection title="2. Alasan Mutasi">
                    {reasonTemplates.length > 0 && (
                        <div className="flex flex-wrap gap-1.5">
                            {reasonTemplates.map((tpl) => (
                                <button
                                    key={tpl}
                                    type="button"
                                    onClick={() => setData('reason', tpl)}
                                    className="rounded-full border border-[var(--color-border)] bg-[var(--color-surface-muted)] px-3 py-1 text-xs text-[var(--color-text-secondary)] hover:bg-[var(--color-neutral-soft)]"
                                >
                                    {tpl}
                                </button>
                            ))}
                        </div>
                    )}

                    <TextareaField
                        name="reason"
                        label="Alasan Mutasi"
                        required
                        rows={3}
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        error={errors.reason}
                        placeholder="Tuliskan alasan pemindahan aset (minimal 10 karakter)..."
                    />
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('mutations.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Mengirim...' : 'Ajukan Mutasi'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
