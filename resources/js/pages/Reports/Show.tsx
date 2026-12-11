import { FilterSelect } from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { inputClass } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, FileSpreadsheet } from 'lucide-react';
import { useState } from 'react';

interface ShowProps {
    report: {
        key: string;
        title: string;
        description: string;
    };
    columns: string[];
    rows: Array<Array<string | number>>;
    totalRows: number;
    filters: {
        date_from: string;
        date_to: string;
        unit_id: string;
        category_id: string;
        status: string;
    };
    canExport: boolean;
    options: {
        units: Array<{ value: string; label: string }>;
        categories: Array<{ value: string; label: string }>;
        statuses: Array<{ value: string; label: string }>;
    };
}

export default function ReportsShow({
    report,
    columns,
    rows,
    totalRows,
    filters: initialFilters,
    canExport,
    options,
}: ShowProps) {
    const [filters, setFilters] = useState(initialFilters);

    const applyFilters = (next: typeof filters) => {
        setFilters(next);
        router.get(route('reports.show', report.key), next, {
            preserveState: true,
        });
    };

    const exportUrl = (format: 'xlsx' | 'csv' | 'pdf') =>
        route('reports.export', {
            type: report.key,
            format,
            ...filters,
        });

    return (
        <AppLayout>
            <Head title={report.title} />

            <PageHeader
                title={report.title}
                description={`${report.description} (${totalRows} baris data)`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('reports.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Laporan</span>
                            </Link>
                        </Button>
                        {canExport && (
                            <>
                                <Button variant="secondary" asChild>
                                    <a href={exportUrl('xlsx')}>
                                        <FileSpreadsheet className="h-4 w-4" />
                                        <span>Excel</span>
                                    </a>
                                </Button>
                                <Button variant="secondary" asChild>
                                    <a href={exportUrl('csv')}>
                                        <Download className="h-4 w-4" />
                                        <span>CSV</span>
                                    </a>
                                </Button>
                                <Button asChild>
                                    <a href={exportUrl('pdf')}>
                                        <Download className="h-4 w-4" />
                                        <span>PDF</span>
                                    </a>
                                </Button>
                            </>
                        )}
                    </div>
                }
            />

            <Card className="mb-4 p-4">
                <div className="flex flex-wrap items-center gap-2">
                    <input
                        type="date"
                        aria-label="Dari tanggal"
                        className={`${inputClass(false)} w-40`}
                        value={filters.date_from}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                date_from: e.target.value,
                            })
                        }
                    />
                    <input
                        type="date"
                        aria-label="Sampai tanggal"
                        className={`${inputClass(false)} w-40`}
                        value={filters.date_to}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                date_to: e.target.value,
                            })
                        }
                    />
                    {options.units.length > 0 && (
                        <FilterSelect
                            label="Unit"
                            value={filters.unit_id}
                            onChange={(v) =>
                                applyFilters({ ...filters, unit_id: v })
                            }
                            options={[
                                { value: '', label: 'Semua Unit' },
                                ...options.units,
                            ]}
                        />
                    )}
                    <FilterSelect
                        label="Kategori"
                        value={filters.category_id}
                        onChange={(v) =>
                            applyFilters({ ...filters, category_id: v })
                        }
                        options={[
                            { value: '', label: 'Semua Kategori' },
                            ...options.categories,
                        ]}
                    />
                    <FilterSelect
                        label="Status"
                        value={filters.status}
                        onChange={(v) =>
                            applyFilters({ ...filters, status: v })
                        }
                        options={[
                            { value: '', label: 'Semua Status' },
                            ...options.statuses,
                        ]}
                    />
                </div>
            </Card>

            <Card className="overflow-x-auto p-4">
                <table className="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr className="border-b border-[var(--color-border-strong)] text-xs font-semibold uppercase text-[var(--color-text-muted)]">
                            {columns.map((col) => (
                                <th key={col} className="px-3 py-2.5">
                                    {col}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[var(--color-border)]">
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={columns.length}
                                    className="px-3 py-8 text-center text-sm text-[var(--color-text-muted)]"
                                >
                                    Tidak ada data untuk filter ini.
                                </td>
                            </tr>
                        ) : (
                            rows.map((row, rIdx) => (
                                <tr
                                    key={rIdx}
                                    className="hover:bg-[var(--color-surface-muted)]"
                                >
                                    {row.map((cell, cIdx) => (
                                        <td
                                            key={cIdx}
                                            className="px-3 py-2.5 text-[var(--color-text)]"
                                        >
                                            {cell}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </Card>
        </AppLayout>
    );
}
