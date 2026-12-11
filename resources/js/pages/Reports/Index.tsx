import { PageHeader } from '@/components/display/page-header';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, FileBarChart } from 'lucide-react';

interface ReportDefinition {
    key: string;
    title: string;
    description: string;
    permission: string;
}

export default function ReportsIndex({
    reports,
}: {
    reports: ReportDefinition[];
}) {
    return (
        <AppLayout>
            <Head title="Laporan" />

            <PageHeader
                title="Pusat Laporan & Analitik"
                description="Pilih jenis laporan untuk pratinjau tabel di layar dan ekspor ke Excel, CSV, atau PDF."
            />

            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                {reports.map((r) => (
                    <Link
                        key={r.key}
                        href={route('reports.show', r.key)}
                        className="group"
                    >
                        <Card className="flex h-full flex-col justify-between p-5 transition group-hover:border-[var(--color-accent)]">
                            <div>
                                <div className="mb-3 flex h-10 w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface-muted)]">
                                    <FileBarChart className="h-5 w-5 text-[var(--color-accent)]" />
                                </div>
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    {r.title}
                                </h2>
                                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">
                                    {r.description}
                                </p>
                            </div>
                            <div className="mt-4 flex items-center gap-1 text-xs font-semibold text-[var(--color-accent)]">
                                <span>Buka Laporan</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </div>
                        </Card>
                    </Link>
                ))}
            </div>
        </AppLayout>
    );
}
