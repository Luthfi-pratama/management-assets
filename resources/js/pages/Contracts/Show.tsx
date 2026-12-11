import { PageHeader } from '@/components/display/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Download, Pencil } from 'lucide-react';

interface ShowProps {
    contract: {
        id: number;
        number: string;
        vendor_name: string | null;
        vendor_phone: string | null;
        vendor_contact: string | null;
        starts_on: string | null;
        ends_on: string | null;
        scope: string;
        value: number;
        notes: string | null;
        is_active: boolean;
        assets: Array<{
            id: number;
            inventory_code: string;
            name: string;
            unit_name: string | null;
        }>;
        attachments: Array<{
            id: number;
            original_name: string;
            download_url: string;
        }>;
    };
    can: { manage: boolean };
}

export default function ContractsShow({ contract, can }: ShowProps) {
    return (
        <AppLayout>
            <Head title={`Kontrak ${contract.number}`} />

            <PageHeader
                title={contract.number}
                description={`${contract.vendor_name || '-'} • ${contract.starts_on ? formatDate(contract.starts_on) : '-'} s.d. ${contract.ends_on ? formatDate(contract.ends_on) : '-'}`}
                actions={
                    <div className="flex items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('contracts.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Kontrak</span>
                            </Link>
                        </Button>
                        {can.manage && (
                            <Button asChild>
                                <Link
                                    href={route('contracts.edit', contract.id)}
                                >
                                    <Pencil className="h-4 w-4" />
                                    <span>Ubah</span>
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <Card className="p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Detail Kontrak
                    </h2>
                    <dl className="mt-3 space-y-2 text-sm">
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Vendor
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {contract.vendor_name}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Kontak Vendor
                            </dt>
                            <dd className="text-[var(--color-text)]">
                                {contract.vendor_contact || '-'} (
                                {contract.vendor_phone || '-'})
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Nilai
                            </dt>
                            <dd className="font-semibold text-[var(--color-text)]">
                                {formatRupiah(contract.value)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-[var(--color-text-muted)]">
                                Cakupan
                            </dt>
                            <dd className="mt-1 text-[var(--color-text)]">
                                {contract.scope}
                            </dd>
                        </div>
                    </dl>

                    {contract.attachments.length > 0 && (
                        <div className="mt-4 space-y-2 border-t border-[var(--color-border)] pt-3">
                            {contract.attachments.map((att) => (
                                <Button
                                    key={att.id}
                                    size="sm"
                                    variant="secondary"
                                    asChild
                                >
                                    <a href={att.download_url}>
                                        <Download className="h-3.5 w-3.5" />
                                        <span>{att.original_name}</span>
                                    </a>
                                </Button>
                            ))}
                        </div>
                    )}
                </Card>

                <Card className="p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Aset Tercakup ({contract.assets.length})
                    </h2>
                    <div className="mt-3 space-y-2">
                        {contract.assets.map((a) => (
                            <Link
                                key={a.id}
                                href={route('assets.show', a.id)}
                                className="block rounded-[12px] border border-[var(--color-border)] p-3 hover:bg-[var(--color-surface-muted)]"
                            >
                                <div className="font-mono text-xs text-[var(--color-text-muted)]">
                                    {a.inventory_code}
                                </div>
                                <div className="text-sm font-medium text-[var(--color-text)]">
                                    {a.name} ({a.unit_name || '-'})
                                </div>
                            </Link>
                        ))}
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
