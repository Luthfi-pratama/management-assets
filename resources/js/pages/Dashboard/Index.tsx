import { ActionList } from '@/components/display/action-list';
import { PageHeader } from '@/components/display/page-header';
import { StatCard } from '@/components/display/stat-card';
import { TickGauge } from '@/components/display/tick-gauge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { PageProps } from '@/types/models';
import { Head, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Boxes,
    CalendarClock,
    Clock,
    FileCheck2,
    Wrench,
} from 'lucide-react';

export default function Dashboard() {
    const { auth } = usePage<PageProps>().props;
    const today = new Date();
    const formattedDate = formatDate(today, 'EEEE, dd MMMM yyyy');

    const actionItems = [
        {
            icon: CalendarClock,
            count: 12,
            label: 'Kalibrasi lewat jatuh tempo',
            href: '/maintenance?status=overdue',
            variant: 'danger' as const,
        },
        {
            icon: AlertCircle,
            count: 2,
            label: 'Tiket kerusakan melewati SLA',
            href: '/tickets?sla=breached',
            variant: 'danger' as const,
        },
        {
            icon: Clock,
            count: 5,
            label: 'Garansi berakhir dalam ≤ 60 hari',
            href: '/contracts?warning=warranty',
            variant: 'warning' as const,
        },
        {
            icon: FileCheck2,
            count: 3,
            label: 'Pengajuan mutasi menunggu persetujuan',
            href: '/approvals',
            variant: 'info' as const,
        },
    ];

    return (
        <AppLayout>
            <Head title="Dashboard" />

            <PageHeader
                title={`Selamat datang, ${auth.user?.name || 'Pengguna'}`}
                description={`Ringkasan Aset — ${formattedDate}`}
                actions={
                    <div className="flex items-center gap-2">
                        <Button variant="secondary" size="sm">
                            Bulan Ini ▾
                        </Button>
                    </div>
                }
            />

            {/* Top Grid: Gauge + Action List & KPI Cards */}
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                {/* Left 4 Cols: Gauge & Perlu Tindakan */}
                <div className="space-y-5 lg:col-span-4">
                    <Card className="flex flex-col items-center">
                        <div className="flex w-full items-center justify-between border-b border-[var(--color-border)] pb-2">
                            <span className="text-sm font-semibold text-[var(--color-text)]">
                                Kesiapan Alat Medis
                            </span>
                            <span className="rounded-full bg-[var(--color-success-soft)] px-2 py-0.5 text-xs font-medium text-[var(--color-success)]">
                                Target 80%
                            </span>
                        </div>

                        <TickGauge
                            value={85.5}
                            numerator={130}
                            denominator={152}
                            label="Indeks Kesiapan Alat"
                            sublabel="130 dari 152 alat medis siap pakai & kalibrasi valid"
                        />
                    </Card>

                    <ActionList title="Perlu Tindakan" items={actionItems} />
                </div>

                {/* Right 8 Cols: Stat Cards & Activity Summary */}
                <div className="space-y-5 lg:col-span-8">
                    {/* 3 Stat Cards Grid */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <StatCard
                            icon={Boxes}
                            label="Total Aset"
                            value="1.250"
                            caption="12 aset baru bulan ini"
                            trend={{ value: '4,2%', positive: true }}
                            href="/assets"
                        />

                        <StatCard
                            icon={Wrench}
                            label="Tiket Aktif"
                            value="8"
                            caption="2 tiket berurgensi Kritis"
                            trend={{ value: '12,5%', positive: true }}
                            href="/tickets"
                        />

                        <StatCard
                            icon={ArrowUpRight}
                            label="Biaya Servis"
                            value="Rp 24,5 jt"
                            caption="Realisasi s.d. bulan berjalan"
                            trend={{ value: '1,8%', positive: false }}
                            href="/reports"
                        />
                    </div>

                    {/* Operational Overview Card */}
                    <Card>
                        <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-4">
                            <div>
                                <h3 className="text-base font-semibold text-[var(--color-text)]">
                                    Aktivitas & Operasional Terkini
                                </h3>
                                <p className="mt-0.5 text-xs text-[var(--color-text-muted)]">
                                    Status operasional alat medis dan penanganan
                                    tiket RSUD
                                </p>
                            </div>
                            <Button variant="secondary" size="sm" asChild>
                                <a href="/assets">Lihat Semua Aset</a>
                            </Button>
                        </div>

                        <div className="grid grid-cols-1 gap-4 pt-4 md:grid-cols-2">
                            <div className="space-y-2 rounded-[var(--radius-md)] bg-[var(--color-surface-muted)] p-4">
                                <div className="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                    Distribusi Status Aset
                                </div>
                                <div className="space-y-1.5 text-xs">
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-1.5">
                                            <span className="h-2 w-2 rounded-full bg-[var(--color-success)]" />
                                            <span>Siap Pakai</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            1.085 (86,8%)
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-1.5">
                                            <span className="h-2 w-2 rounded-full bg-[var(--color-warning)]" />
                                            <span>Dalam Perbaikan</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            85 (6,8%)
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-1.5">
                                            <span className="h-2 w-2 rounded-full bg-[var(--color-danger)]" />
                                            <span>Tidak Laik Pakai</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            48 (3,8%)
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-1.5">
                                            <span className="h-2 w-2 rounded-full bg-[var(--color-info)]" />
                                            <span>Dalam Mutasi / Pinjam</span>
                                        </span>
                                        <span className="font-semibold tabular-nums">
                                            32 (2,6%)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div className="space-y-2 rounded-[var(--radius-md)] bg-[var(--color-surface-muted)] p-4">
                                <div className="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                                    Kepatuhan Kalibrasi & PM
                                </div>
                                <div className="space-y-2 text-xs">
                                    <div>
                                        <div className="mb-1 flex justify-between">
                                            <span className="text-[var(--color-text-secondary)]">
                                                Kepatuhan Kalibrasi Medis
                                            </span>
                                            <span className="font-semibold text-[var(--color-success)]">
                                                92%
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-white">
                                            <div className="h-full w-[92%] rounded-full bg-[var(--color-success)]" />
                                        </div>
                                    </div>

                                    <div>
                                        <div className="mb-1 flex justify-between">
                                            <span className="text-[var(--color-text-secondary)]">
                                                Penyelesaian PM Bulan Ini
                                            </span>
                                            <span className="font-semibold text-[var(--color-primary)]">
                                                78%
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-white">
                                            <div className="h-full w-[78%] rounded-full bg-[var(--color-primary)]" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
