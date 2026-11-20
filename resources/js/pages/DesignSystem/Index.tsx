import { DataTable } from '@/components/data/data-table';
import { ActionList } from '@/components/display/action-list';
import { ApprovalStepper } from '@/components/display/approval-stepper';
import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { StatCard } from '@/components/display/stat-card';
import { StatusBadge } from '@/components/display/status-badge';
import { TickGauge } from '@/components/display/tick-gauge';
import { Timeline } from '@/components/display/timeline';
import { TrendBadge } from '@/components/display/trend-badge';
import { FileDropzone } from '@/components/form/file-dropzone';
import { FormSection } from '@/components/form/form-section';
import { MoneyField } from '@/components/form/money-field';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { AlertTriangle, Boxes, Clock, Plus, Wrench } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

export default function DesignSystemIndex() {
    const [reasonOpen, setReasonOpen] = useState(false);
    const [moneyValue, setMoneyValue] = useState(12500000);
    const [searchTerm, setSearchTerm] = useState('');

    const demoTableData = [
        {
            id: 1,
            code: 'MED-2026-0001',
            name: 'Defibrillator Mindray D3',
            unit: 'ICU',
            status: 'SIAP_PAKAI',
            condition: 'BAIK',
        },
        {
            id: 2,
            code: 'MED-2026-0002',
            name: 'Patient Monitor Philips G30',
            unit: 'IGD',
            status: 'DALAM_PERBAIKAN',
            condition: 'RUSAK_RINGAN',
        },
        {
            id: 3,
            code: 'MED-2026-0003',
            name: 'Syringe Pump Terumo TE-331',
            unit: 'ICU',
            status: 'TIDAK_LAIK_PAKAI',
            condition: 'RUSAK_BERAT',
        },
        {
            id: 4,
            code: 'NON-2026-0010',
            name: 'AC Daikin 2 PK Split Inverter',
            unit: 'IPSRS',
            status: 'SIAP_PAKAI',
            condition: 'BAIK',
        },
    ];

    const filteredTableData = demoTableData.filter(
        (item) =>
            item.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
            item.code.toLowerCase().includes(searchTerm.toLowerCase()),
    );

    return (
        <AppLayout>
            <Head title="Design System Showcase" />

            <PageHeader
                title="Sistem Desain SIM-Aset RSUD"
                description="Katalog visual komponen bersama, token warna, tipografi, dan status badge sesuai docs/design.md"
                actions={
                    <Button
                        variant="primary"
                        onClick={() => toast.success('Desain Sistem Aktif!')}
                    >
                        Tes Toast Sonner
                    </Button>
                }
            />

            <div className="space-y-10">
                {/* 1. Token Warna & Palet */}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            1. Token Warna Inti (design.md §2)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div>
                            <h4 className="mb-2 text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                Warna Dasar & Merek
                            </h4>
                            <div className="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4 md:grid-cols-6">
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]" />
                                    <span className="font-semibold">
                                        bg / surface
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #FFFFFF
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-surface-muted)]" />
                                    <span className="font-semibold">
                                        surface-muted
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #F6F5F2
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-border)]" />
                                    <span className="font-semibold">
                                        border
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #E7E5E0
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-border-strong)]" />
                                    <span className="font-semibold">
                                        border-strong
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #D6D3CC
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-text)]" />
                                    <span className="font-semibold">text</span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #111111
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-brand)]" />
                                    <span className="font-semibold">brand</span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #1F3D2B
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 className="mb-2 text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                Warna Aksen (Oranye Aksi & Indigo Data)
                            </h4>
                            <div className="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4 md:grid-cols-5">
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-primary)]" />
                                    <span className="font-semibold">
                                        primary (oranye)
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #FF5A1F
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-primary-soft)]" />
                                    <span className="font-semibold">
                                        primary-soft
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #FFEDE5
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-accent)]" />
                                    <span className="font-semibold">
                                        accent (indigo)
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #3B3F91
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-accent-line)]" />
                                    <span className="font-semibold">
                                        accent-line
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #8B86E3
                                    </p>
                                </div>
                                <div className="rounded-xl border border-[var(--color-border)] bg-white p-3 text-center">
                                    <div className="mb-1.5 h-8 w-full rounded-lg bg-[var(--color-accent-soft)]" />
                                    <span className="font-semibold">
                                        accent-soft
                                    </span>
                                    <p className="text-[10px] text-[var(--color-text-muted)]">
                                        #E4E2F8
                                    </p>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* 2. Tombol (Buttons) */}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            2. Varian Tombol (Button Pill - design.md §4.1)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <Button variant="primary">
                                <Plus className="mr-1 h-4 w-4" />
                                Primary Action
                            </Button>
                            <Button variant="secondary">
                                Secondary Action
                            </Button>
                            <Button variant="dark">Dark Pill</Button>
                            <Button variant="ghost">Ghost Button</Button>
                            <Button variant="danger">Danger Action</Button>
                            <Button variant="icon" aria-label="Icon button">
                                <Boxes className="h-4 w-4" />
                            </Button>
                            <Button variant="primary" loading>
                                Loading
                            </Button>
                            <Button variant="primary" disabled>
                                Disabled
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                {/* 3. Status Badges */}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            3. Peta Status & Kondisi Aset (design.md §2.4)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div>
                            <h4 className="mb-2 text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                Status Operasional Aset
                            </h4>
                            <div className="flex flex-wrap gap-2">
                                <StatusBadge
                                    type="asset"
                                    value="TERDAFTAR_DRAFT"
                                />
                                <StatusBadge type="asset" value="SIAP_PAKAI" />
                                <StatusBadge
                                    type="asset"
                                    value="DALAM_PERBAIKAN"
                                />
                                <StatusBadge
                                    type="asset"
                                    value="TIDAK_LAIK_PAKAI"
                                />
                                <StatusBadge
                                    type="asset"
                                    value="DALAM_MUTASI"
                                />
                                <StatusBadge type="asset" value="DIPINJAM" />
                                <StatusBadge
                                    type="asset"
                                    value="DIUSULKAN_HAPUS"
                                />
                                <StatusBadge type="asset" value="DIHAPUSKAN" />
                            </div>
                        </div>

                        <div>
                            <h4 className="mb-2 text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                Kondisi Fisik BMD & Urgensi
                            </h4>
                            <div className="flex flex-wrap gap-2">
                                <StatusBadge type="condition" value="BAIK" />
                                <StatusBadge
                                    type="condition"
                                    value="RUSAK_RINGAN"
                                />
                                <StatusBadge
                                    type="condition"
                                    value="RUSAK_BERAT"
                                />
                                <span className="mx-1 h-5 w-px bg-[var(--color-border)]" />
                                <StatusBadge type="urgency" value="RENDAH" />
                                <StatusBadge type="urgency" value="SEDANG" />
                                <StatusBadge type="urgency" value="TINGGI" />
                                <StatusBadge type="urgency" value="KRITIS" />
                            </div>
                        </div>

                        <div>
                            <h4 className="mb-2 text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                                Lencana Tren (TrendBadge)
                            </h4>
                            <div className="flex flex-wrap gap-2">
                                <TrendBadge value="37,8%" positive={true} />
                                <TrendBadge value="5,2%" positive={false} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* 4. Stat Cards & Gauge */}
                <div className="grid grid-cols-1 gap-5 md:grid-cols-12">
                    <div className="md:col-span-4">
                        <Card className="flex flex-col items-center">
                            <CardHeader className="w-full">
                                <CardTitle>Radial Tick Gauge</CardTitle>
                            </CardHeader>
                            <TickGauge
                                value={79}
                                numerator={130}
                                denominator={152}
                                label="Indeks Kesiapan Alat"
                                sublabel="Target RSUD ≥ 80%"
                            />
                        </Card>
                    </div>

                    <div className="space-y-4 md:col-span-8">
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <StatCard
                                icon={Boxes}
                                label="Total Aset Medis"
                                value="1.850"
                                caption="12 aset baru minggu ini"
                                trend={{ value: '37,8%', positive: true }}
                            />
                            <StatCard
                                icon={Wrench}
                                label="Tiket Aktif"
                                value="24"
                                caption="MTTR rata-rata 3,2 jam"
                                trend={{ value: '8,4%', positive: false }}
                            />
                        </div>

                        <ActionList
                            title="Panel Perlu Tindakan (ActionList)"
                            items={[
                                {
                                    icon: AlertTriangle,
                                    count: 12,
                                    label: 'Kalibrasi lewat jatuh tempo',
                                },
                                {
                                    icon: Clock,
                                    count: 4,
                                    label: 'Tiket mendekati batas SLA',
                                },
                            ]}
                        />
                    </div>
                </div>

                {/* 5. Stepper & Timeline */}
                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Approval Stepper</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ApprovalStepper
                                steps={[
                                    {
                                        title: 'Diajukan',
                                        status: 'completed',
                                        description: 'Staf Unit',
                                    },
                                    {
                                        title: 'Disetujui Pejabat',
                                        status: 'completed',
                                        description: 'PPK',
                                    },
                                    {
                                        title: 'Disetujui Manajemen',
                                        status: 'active',
                                        description: 'Direktur',
                                    },
                                    {
                                        title: 'Diterima',
                                        status: 'pending',
                                        description: 'Unit Tujuan',
                                    },
                                ]}
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Timeline Riwayat</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Timeline
                                items={[
                                    {
                                        title: 'Kalibrasi Berkala Lulus',
                                        at: '20 Nov 2026, 10:00 WIB',
                                        by: 'Teknisi Elektromedis',
                                        variant: 'success',
                                        description:
                                            'Sertifikat terbit No. 120/KAL/2026, berlaku hingga Nov 2027.',
                                    },
                                    {
                                        title: 'Tiket Perbaikan Dibuka',
                                        at: '15 Nov 2026, 08:30 WIB',
                                        by: 'Perawat ICU',
                                        variant: 'warning',
                                        description:
                                            'Gejala: Tampilan layar monitor kedip-kedip saat dinyalakan.',
                                    },
                                ]}
                            />
                        </CardContent>
                    </Card>
                </div>

                {/* 6. Form Components & MoneyField */}
                <FormSection
                    title="Form Components (MoneyField, Dropzone, Dialog)"
                    description="Input Rupiah dengan format otomatis dan File Dropzone"
                >
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <MoneyField
                            label="Nilai Perolehan Aset"
                            value={moneyValue}
                            onValueChange={setMoneyValue}
                            required
                        />
                        <div className="flex flex-col justify-end">
                            <Button
                                variant="secondary"
                                onClick={() => setReasonOpen(true)}
                                className="w-fit"
                            >
                                Buka Reason Dialog (Tolak / Koreksi)
                            </Button>
                        </div>
                    </div>

                    <FileDropzone
                        label="Unggah Lampiran Berita Acara / Foto"
                        description="Format PDF, JPG, PNG hingga 10 MB"
                    />
                </FormSection>

                {/* 7. DataTable Preview */}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            DataTable (Desktop & Mobile Responsif)
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DataTable
                            columns={[
                                {
                                    header: 'Kode',
                                    accessorKey: 'code',
                                    className: 'font-mono',
                                },
                                {
                                    header: 'Nama Aset',
                                    accessorKey: 'name',
                                    className: 'font-semibold',
                                },
                                { header: 'Unit', accessorKey: 'unit' },
                                {
                                    header: 'Status',
                                    cell: (item) => (
                                        <StatusBadge
                                            type="asset"
                                            value={item.status}
                                        />
                                    ),
                                },
                                {
                                    header: 'Kondisi',
                                    cell: (item) => (
                                        <StatusBadge
                                            type="condition"
                                            value={item.condition}
                                        />
                                    ),
                                },
                            ]}
                            data={filteredTableData}
                            searchPlaceholder="Cari nama atau kode aset..."
                            searchValue={searchTerm}
                            onSearchChange={setSearchTerm}
                        />
                    </CardContent>
                </Card>

                {/* 8. Empty State Preview */}
                <EmptyState
                    icon={Boxes}
                    title="Contoh Empty State"
                    description="Belum ada transaksi peminjaman aset untuk periode ini."
                    action={{
                        label: 'Buat Pengajuan Baru',
                        onClick: () => toast.info('Aksi klik Empty State'),
                    }}
                />
            </div>

            {/* Interactive ReasonDialog */}
            <ReasonDialog
                open={reasonOpen}
                onOpenChange={setReasonOpen}
                title="Tolak Pengajuan Mutasi"
                onConfirm={(reason) => {
                    toast.error(`Pengajuan ditolak dengan alasan: "${reason}"`);
                }}
            />
        </AppLayout>
    );
}
