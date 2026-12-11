import { FilterSelect } from '@/components/data/filter-select';
import { ActionList } from '@/components/display/action-list';
import { PageHeader } from '@/components/display/page-header';
import { StatCard } from '@/components/display/stat-card';
import { StatusBadge } from '@/components/display/status-badge';
import { TickGauge } from '@/components/display/tick-gauge';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { formatCompact, formatDate, formatRupiah } from '@/lib/format';
import { PageProps } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertCircle,
    Boxes,
    CalendarClock,
    Clock,
    FileCheck2,
    Gauge,
    Wrench,
} from 'lucide-react';
import { useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

interface DashboardData {
    period: string;
    can_view_value: boolean;
    summary: {
        total_assets: number;
        new_assets_in_period: number;
        new_assets_trend_pct: number;
        total_acquisition_value: number | null;
        total_book_value: number | null;
        active_tickets_count: number;
        upcoming_maintenance_count: number;
    };
    readiness: {
        numerator: number;
        denominator: number;
        percentage: number;
    };
    action_counts: {
        overdue_calibrations: number;
        breached_tickets: number;
        expiring_warranties: number;
        pending_approvals: number;
    };
    kpis: {
        mttr_hours: number;
        avg_response_minutes: number;
        pm_compliance_pct: number;
        critical_uptime_pct: number;
    };
    status_distribution: Array<{
        status: string;
        label: string;
        count: number;
    }>;
    tickets_per_day: Array<{
        date: string;
        medis: number;
        non_medis: number;
    }>;
    maintenance_cost_monthly: Array<{
        month: string;
        cost: number;
    }> | null;
    top_broken_assets: Array<{
        asset_id: number;
        inventory_code: string | null;
        name: string | null;
        tickets_count: number;
        total_cost: number | null;
    }>;
}

interface DashboardProps {
    dashboard: DashboardData;
    units: Array<{ value: string; label: string }>;
    selectedUnitId: string;
}

export default function Dashboard({
    dashboard,
    units,
    selectedUnitId,
}: DashboardProps) {
    const { auth } = usePage<PageProps>().props;
    const [ticketChartTab, setTicketChartTab] = useState<'medis' | 'non_medis'>(
        'medis',
    );
    const formattedDate = formatDate(new Date(), 'EEEE, dd MMMM yyyy');

    const actionItems = [
        {
            icon: CalendarClock,
            count: dashboard.action_counts.overdue_calibrations,
            label: 'Kalibrasi lewat jatuh tempo',
            href: '/maintenance?tab=due',
            variant: 'danger' as const,
        },
        {
            icon: AlertCircle,
            count: dashboard.action_counts.breached_tickets,
            label: 'Tiket kerusakan melewati SLA',
            href: '/tickets?sla=breached',
            variant: 'danger' as const,
        },
        {
            icon: Clock,
            count: dashboard.action_counts.expiring_warranties,
            label: 'Garansi berakhir dalam ≤ 60 hari',
            href: '/contracts',
            variant: 'warning' as const,
        },
        {
            icon: FileCheck2,
            count: dashboard.action_counts.pending_approvals,
            label: 'Pengajuan menunggu persetujuan',
            href: '/approvals',
            variant: 'info' as const,
        },
    ];

    const navigateFilter = (period: string, unitId: string) => {
        router.get(
            route('dashboard'),
            { period, unit_id: unitId || undefined },
            { preserveState: true },
        );
    };

    const maxStatusCount = Math.max(
        1,
        ...dashboard.status_distribution.map((s) => s.count),
    );

    return (
        <AppLayout>
            <Head title="Dashboard" />

            <PageHeader
                title={`Selamat datang, ${auth.user?.name || 'Pengguna'}`}
                description={`Ringkasan Aset — ${formattedDate}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {units.length > 0 && (
                            <FilterSelect
                                label="Filter Unit"
                                value={selectedUnitId}
                                onChange={(v) =>
                                    navigateFilter(dashboard.period, v)
                                }
                                options={[
                                    { value: '', label: 'Semua Unit' },
                                    ...units,
                                ]}
                            />
                        )}
                        <FilterSelect
                            label="Periode"
                            value={dashboard.period}
                            onChange={(v) => navigateFilter(v, selectedUnitId)}
                            options={[
                                { value: 'month', label: 'Bulan Ini' },
                                { value: 'quarter', label: 'Triwulan Ini' },
                                { value: 'year', label: 'Tahun Ini' },
                                { value: 'all', label: 'Semua Waktu' },
                            ]}
                        />
                    </div>
                }
            />

            {/* Top Grid: 4 cols Gauge + ActionList | 8 cols KPI & Charts */}
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div className="space-y-5 lg:col-span-4">
                    <Card className="flex flex-col items-center p-5">
                        <div className="flex w-full items-center justify-between border-b border-[var(--color-border)] pb-2">
                            <span className="text-sm font-semibold text-[var(--color-text)]">
                                Kesiapan Alat Medis
                            </span>
                            <span className="rounded-full bg-[var(--color-success-soft)] px-2 py-0.5 text-xs font-medium text-[var(--color-success)]">
                                Target 80%
                            </span>
                        </div>

                        <TickGauge
                            value={dashboard.readiness.percentage}
                            numerator={dashboard.readiness.numerator}
                            denominator={dashboard.readiness.denominator}
                            label="Indeks Kesiapan Alat"
                            sublabel={`${dashboard.readiness.numerator} dari ${dashboard.readiness.denominator} alat medis siap pakai & kalibrasi valid`}
                        />
                    </Card>

                    <ActionList title="Perlu Tindakan" items={actionItems} />
                </div>

                <div className="space-y-5 lg:col-span-8">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <StatCard
                            icon={Boxes}
                            label="Total Aset Aktif"
                            value={String(dashboard.summary.total_assets)}
                            caption={`${dashboard.summary.new_assets_in_period} aset baru pada periode ini`}
                            trend={{
                                value: `${Math.abs(dashboard.summary.new_assets_trend_pct)}%`,
                                positive:
                                    dashboard.summary.new_assets_trend_pct >= 0,
                            }}
                            href="/assets"
                        />
                        <Card className="p-5">
                            <div className="grid grid-cols-2 divide-x divide-[var(--color-border)]">
                                <Link href="/tickets" className="pr-4">
                                    <div className="text-xs font-medium text-[var(--color-text-muted)]">
                                        Tiket Aktif
                                    </div>
                                    <div className="mt-2 text-3xl font-semibold tabular-nums text-[var(--color-text)]">
                                        {dashboard.summary.active_tickets_count}
                                    </div>
                                </Link>
                                <Link
                                    href="/maintenance?tab=due"
                                    className="pl-4"
                                >
                                    <div className="text-xs font-medium text-[var(--color-text-muted)]">
                                        Jadwal ≤ 30 Hari
                                    </div>
                                    <div className="mt-2 text-3xl font-semibold tabular-nums text-[var(--color-text)]">
                                        {
                                            dashboard.summary
                                                .upcoming_maintenance_count
                                        }
                                    </div>
                                </Link>
                            </div>
                        </Card>
                    </div>

                    {dashboard.can_view_value &&
                        dashboard.maintenance_cost_monthly && (
                            <Card className="p-5">
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-base font-semibold text-[var(--color-text)]">
                                            Biaya Pemeliharaan (12 Bulan)
                                        </h2>
                                        <p className="text-xs text-[var(--color-text-muted)]">
                                            Nilai Buku:{' '}
                                            {formatRupiah(
                                                dashboard.summary
                                                    .total_book_value ?? 0,
                                            )}{' '}
                                            / Perolehan:{' '}
                                            {formatRupiah(
                                                dashboard.summary
                                                    .total_acquisition_value ??
                                                    0,
                                            )}
                                        </p>
                                    </div>
                                </div>
                                <div className="h-52 w-full">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <LineChart
                                            data={
                                                dashboard.maintenance_cost_monthly
                                            }
                                        >
                                            <CartesianGrid
                                                strokeDasharray="3 3"
                                                stroke="var(--color-border)"
                                            />
                                            <XAxis
                                                dataKey="month"
                                                tick={{ fontSize: 11 }}
                                            />
                                            <YAxis
                                                tickFormatter={(v) =>
                                                    formatCompact(Number(v))
                                                }
                                                tick={{ fontSize: 11 }}
                                            />
                                            <Tooltip
                                                formatter={(v) =>
                                                    formatRupiah(Number(v))
                                                }
                                            />
                                            <Line
                                                type="monotone"
                                                dataKey="cost"
                                                stroke="var(--color-accent)"
                                                strokeWidth={2}
                                                dot={{ r: 3 }}
                                            />
                                        </LineChart>
                                    </ResponsiveContainer>
                                </div>
                            </Card>
                        )}

                    <Card className="p-5">
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Tiket Kerusakan per Hari (14 Hari Terakhir)
                            </h2>
                            <div className="flex gap-1.5">
                                <button
                                    type="button"
                                    onClick={() => setTicketChartTab('medis')}
                                    className={`rounded-full px-3 py-1 text-xs font-medium ${
                                        ticketChartTab === 'medis'
                                            ? 'bg-[var(--color-dark)] text-white'
                                            : 'border border-[var(--color-border)] text-[var(--color-text-secondary)]'
                                    }`}
                                >
                                    Alat Medis
                                </button>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setTicketChartTab('non_medis')
                                    }
                                    className={`rounded-full px-3 py-1 text-xs font-medium ${
                                        ticketChartTab === 'non_medis'
                                            ? 'bg-[var(--color-dark)] text-white'
                                            : 'border border-[var(--color-border)] text-[var(--color-text-secondary)]'
                                    }`}
                                >
                                    Non-Medis
                                </button>
                            </div>
                        </div>
                        <div className="h-48 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={dashboard.tickets_per_day}>
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        stroke="var(--color-border)"
                                    />
                                    <XAxis
                                        dataKey="date"
                                        tick={{ fontSize: 11 }}
                                    />
                                    <YAxis
                                        allowDecimals={false}
                                        tick={{ fontSize: 11 }}
                                    />
                                    <Tooltip />
                                    <Bar
                                        dataKey={ticketChartTab}
                                        fill="var(--color-accent)"
                                        radius={[6, 6, 0, 0]}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </div>
            </div>

            {/* Second Row: KPIs + Status Distribution + Top 10 */}
            <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    icon={Wrench}
                    label="MTTR (Rata-rata Selesai)"
                    value={`${dashboard.kpis.mttr_hours} jam`}
                    caption={`Respon rata-rata: ${dashboard.kpis.avg_response_minutes} mnt`}
                />
                <StatCard
                    icon={CalendarClock}
                    label="Kepatuhan PM & Kalibrasi"
                    value={`${dashboard.kpis.pm_compliance_pct}%`}
                />
                <StatCard
                    icon={Activity}
                    label="Uptime Alat Medis Kritis"
                    value={`${dashboard.kpis.critical_uptime_pct}%`}
                />
                <StatCard
                    icon={Gauge}
                    label="Indeks Kesiapan"
                    value={`${dashboard.readiness.percentage}%`}
                />
            </div>

            <div className="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-12">
                <Card className="p-5 lg:col-span-5">
                    <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                        Distribusi Status Aset
                    </h2>
                    <div className="space-y-2.5">
                        {dashboard.status_distribution.map((s) => (
                            <div key={s.status} className="space-y-1">
                                <div className="flex items-center justify-between text-xs">
                                    <StatusBadge
                                        type="asset"
                                        value={s.status}
                                    />
                                    <span className="font-semibold tabular-nums text-[var(--color-text)]">
                                        {s.count}
                                    </span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-[var(--color-neutral-soft)]">
                                    <div
                                        className="h-full bg-[var(--color-accent)]"
                                        style={{
                                            width: `${Math.round((s.count / maxStatusCount) * 100)}%`,
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </Card>

                <Card className="p-5 lg:col-span-7">
                    <h2 className="mb-3 text-base font-semibold text-[var(--color-text)]">
                        Top 10 Aset Paling Sering Rusak
                    </h2>
                    {dashboard.top_broken_assets.length === 0 ? (
                        <p className="text-sm text-[var(--color-text-muted)]">
                            Belum ada data tiket kerusakan.
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {dashboard.top_broken_assets.map((item) => (
                                <Link
                                    key={item.asset_id}
                                    href={route('assets.show', item.asset_id)}
                                    className="flex items-center justify-between rounded-[10px] border border-[var(--color-border)] px-3 py-2 text-sm hover:bg-[var(--color-surface-muted)]"
                                >
                                    <div>
                                        <span className="font-mono text-xs text-[var(--color-text-muted)]">
                                            {item.inventory_code}
                                        </span>{' '}
                                        <span className="font-medium text-[var(--color-text)]">
                                            {item.name}
                                        </span>
                                    </div>
                                    <div className="text-xs font-semibold tabular-nums text-[var(--color-text)]">
                                        {item.tickets_count} tiket
                                        {dashboard.can_view_value &&
                                        item.total_cost !== null
                                            ? ` • ${formatRupiah(item.total_cost)}`
                                            : ''}
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
