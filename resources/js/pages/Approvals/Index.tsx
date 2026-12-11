import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Stamp, XCircle } from 'lucide-react';
import { useState } from 'react';

interface ApprovalRow {
    id: number;
    step: string;
    step_label: string;
    sequence: number;
    type_label: string;
    number: string;
    asset_summary: string;
    value: number;
    requester_name: string;
    detail_url: string;
    on_behalf_of_name: string | null;
    created_at: string | null;
}

export default function ApprovalsIndex({
    approvals,
}: {
    approvals: ApprovalRow[];
}) {
    const [approveTarget, setApproveTarget] = useState<ApprovalRow | null>(
        null,
    );
    const [rejectTarget, setRejectTarget] = useState<ApprovalRow | null>(null);

    return (
        <AppLayout>
            <Head title="Persetujuan" />

            <PageHeader
                title="Antrean Persetujuan"
                description="Daftar pengajuan mutasi dan penghapusan yang menunggu keputusan Anda (termasuk via delegasi aktif)."
            />

            {approvals.length === 0 ? (
                <Card className="p-8">
                    <EmptyState
                        icon={Stamp}
                        title="Tidak ada persetujuan menunggu"
                        description="Seluruh pengajuan yang memerlukan persetujuan Anda telah diputuskan."
                    />
                </Card>
            ) : (
                <div className="space-y-3">
                    {approvals.map((item) => (
                        <Card key={item.id} className="p-5">
                            <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="rounded-full bg-[var(--color-accent-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-accent)]">
                                            {item.type_label}
                                        </span>
                                        <span className="font-mono text-sm font-semibold text-[var(--color-text)]">
                                            {item.number}
                                        </span>
                                        <span className="rounded-full bg-[var(--color-info-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-info)]">
                                            Tahap: {item.step_label}
                                        </span>
                                        {item.on_behalf_of_name && (
                                            <span className="rounded-full bg-[var(--color-warning-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-warning)]">
                                                a.n. {item.on_behalf_of_name}
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-sm font-medium text-[var(--color-text)]">
                                        {item.asset_summary}
                                    </div>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        Pengaju: {item.requester_name} • Nilai:{' '}
                                        {formatRupiah(item.value)} • Diajukan:{' '}
                                        {item.created_at
                                            ? formatDateTime(item.created_at)
                                            : '-'}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    <Button
                                        variant="secondary"
                                        size="sm"
                                        asChild
                                    >
                                        <Link href={item.detail_url}>
                                            Lihat Detail
                                        </Link>
                                    </Button>
                                    <Button
                                        size="sm"
                                        onClick={() => setApproveTarget(item)}
                                    >
                                        <CheckCircle2 className="h-4 w-4" />
                                        <span>Setujui</span>
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="danger"
                                        onClick={() => setRejectTarget(item)}
                                    >
                                        <XCircle className="h-4 w-4" />
                                        <span>Tolak</span>
                                    </Button>
                                </div>
                            </div>
                        </Card>
                    ))}
                </div>
            )}

            <ConfirmDialog
                open={Boolean(approveTarget)}
                onOpenChange={(open) => !open && setApproveTarget(null)}
                title={`Setujui ${approveTarget?.number ?? ''}?`}
                description={
                    approveTarget?.on_behalf_of_name
                        ? `Anda akan menyetujui pengajuan ini atas nama ${approveTarget.on_behalf_of_name}.`
                        : 'Pengajuan akan diteruskan ke tahap berikutnya atau siap dilaksanakan.'
                }
                confirmText="Ya, Setujui"
                onConfirm={() => {
                    if (!approveTarget) return;
                    router.post(
                        route('approvals.decide', approveTarget.id),
                        { approve: true },
                        { onFinish: () => setApproveTarget(null) },
                    );
                }}
            />

            <ReasonDialog
                open={Boolean(rejectTarget)}
                onOpenChange={(open) => !open && setRejectTarget(null)}
                title={`Tolak ${rejectTarget?.number ?? ''}`}
                description="Masukkan alasan penolakan (minimal 10 karakter)."
                confirmText="Tolak Pengajuan"
                variant="danger"
                onConfirm={(reason) => {
                    if (!rejectTarget) return;
                    router.post(
                        route('approvals.decide', rejectTarget.id),
                        { approve: false, reason },
                        { onSuccess: () => setRejectTarget(null) },
                    );
                }}
            />
        </AppLayout>
    );
}
