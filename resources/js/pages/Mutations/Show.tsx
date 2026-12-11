import {
    ApprovalStepper,
    type StepItem,
} from '@/components/display/approval-stepper';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { AppLayout } from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Download, Play, XCircle } from 'lucide-react';
import { useState } from 'react';

interface MutationDetail {
    id: number;
    number: string;
    status: string;
    status_label: string;
    reason: string;
    is_cross_unit: boolean;
    requires_management: boolean;
    from_unit_name: string | null;
    from_room_name: string | null;
    to_unit_name: string | null;
    to_room_name: string | null;
    requester_name: string | null;
    processor_name: string | null;
    receiver_name: string | null;
    processed_at: string | null;
    received_at: string | null;
    cancelled_reason: string | null;
    created_at: string | null;
    asset: {
        id: number;
        inventory_code: string;
        name: string;
        status: string;
        acquisition_value: number;
    } | null;
    approvals: Array<{
        id: number;
        step: string;
        step_label: string;
        sequence: number;
        decision: string;
        decision_label: string;
        approver_name: string | null;
        on_behalf_of_name: string | null;
        reason: string | null;
        decided_at: string | null;
    }>;
}

interface ShowProps {
    mutation: MutationDetail;
    can: {
        process: boolean;
        receive: boolean;
        cancel: boolean;
    };
}

export default function MutationsShow({ mutation, can }: ShowProps) {
    const [receiveOpen, setReceiveOpen] = useState(false);
    const [cancelOpen, setCancelOpen] = useState(false);

    const steps: StepItem[] = [
        {
            title: 'Pengajuan',
            status: 'completed',
            description: mutation.requester_name || undefined,
        },
        ...mutation.approvals.map((a) => ({
            title: a.step_label,
            status: (a.decision === 'DISETUJUI'
                ? 'completed'
                : a.decision === 'DITOLAK'
                  ? 'pending'
                  : 'active') as StepItem['status'],
            description: a.approver_name
                ? a.on_behalf_of_name
                    ? `${a.approver_name} (a.n. ${a.on_behalf_of_name})`
                    : a.approver_name
                : 'Menunggu keputusan',
        })),
        {
            title: 'Serah Terima Unit Tujuan',
            status:
                mutation.status === 'DITERIMA'
                    ? 'completed'
                    : mutation.status === 'DISETUJUI'
                      ? 'active'
                      : 'pending',
            description: mutation.receiver_name || undefined,
        },
    ];

    return (
        <AppLayout>
            <Head title={`Mutasi ${mutation.number}`} />

            <PageHeader
                title={mutation.number}
                description={`${mutation.asset?.name || '-'} (${mutation.asset?.inventory_code || '-'})`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('mutations.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Mutasi</span>
                            </Link>
                        </Button>
                        <Button variant="secondary" asChild>
                            <a
                                href={route(
                                    'mutations.berita-acara',
                                    mutation.id,
                                )}
                            >
                                <Download className="h-4 w-4" />
                                <span>Unduh Berita Acara</span>
                            </a>
                        </Button>
                        {can.process && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('mutations.process', mutation.id),
                                    )
                                }
                            >
                                <Play className="h-4 w-4" />
                                <span>Proses Mutasi</span>
                            </Button>
                        )}
                        {can.receive && (
                            <Button onClick={() => setReceiveOpen(true)}>
                                <CheckCircle2 className="h-4 w-4" />
                                <span>Konfirmasi Terima</span>
                            </Button>
                        )}
                        {can.cancel && (
                            <Button
                                variant="danger"
                                onClick={() => setCancelOpen(true)}
                            >
                                <XCircle className="h-4 w-4" />
                                <span>Batalkan</span>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="mb-4 flex items-center gap-2">
                <StatusBadge type="mutation" value={mutation.status} />
                <span className="text-xs text-[var(--color-text-muted)]">
                    {mutation.is_cross_unit ? 'Lintas Unit' : 'Satu Unit'}
                </span>
            </div>

            <Card className="mb-4 p-5">
                <ApprovalStepper steps={steps} />
            </Card>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <Card className="p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Detail Pemindahan
                    </h2>
                    <dl className="mt-3 space-y-2 text-sm">
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Asal
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {mutation.from_unit_name} —{' '}
                                {mutation.from_room_name}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Tujuan
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {mutation.to_unit_name} —{' '}
                                {mutation.to_room_name}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Nilai Perolehan
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {formatRupiah(
                                    mutation.asset?.acquisition_value ?? 0,
                                )}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-[var(--color-text-muted)]">
                                Alasan
                            </dt>
                            <dd className="mt-1 text-[var(--color-text)]">
                                {mutation.reason}
                            </dd>
                        </div>
                        {mutation.cancelled_reason && (
                            <div>
                                <dt className="text-xs text-[var(--color-danger)]">
                                    Alasan Penolakan / Pembatalan
                                </dt>
                                <dd className="mt-1 text-[var(--color-danger)]">
                                    {mutation.cancelled_reason}
                                </dd>
                            </div>
                        )}
                    </dl>
                </Card>

                {mutation.asset && (
                    <Card className="p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Aset Terkait
                            </h2>
                            <Button size="sm" variant="secondary" asChild>
                                <Link
                                    href={route(
                                        'assets.show',
                                        mutation.asset.id,
                                    )}
                                >
                                    Detail Aset
                                </Link>
                            </Button>
                        </div>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Nama
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {mutation.asset.name}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Kode Inventaris
                                </dt>
                                <dd className="font-mono text-[var(--color-text)]">
                                    {mutation.asset.inventory_code}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Status Aset
                                </dt>
                                <dd>
                                    <StatusBadge
                                        type="asset"
                                        value={mutation.asset.status}
                                    />
                                </dd>
                            </div>
                        </dl>
                    </Card>
                )}
            </div>

            <ConfirmDialog
                open={receiveOpen}
                onOpenChange={setReceiveOpen}
                title="Konfirmasi Penerimaan Mutasi?"
                description="Lokasi aset akan diperbarui ke ruangan/unit tujuan dan status aset menjadi Siap Pakai."
                confirmText="Ya, Terima Aset"
                onConfirm={() => {
                    router.post(
                        route('mutations.receive', mutation.id),
                        {},
                        { onFinish: () => setReceiveOpen(false) },
                    );
                }}
            />

            <ReasonDialog
                open={cancelOpen}
                onOpenChange={setCancelOpen}
                title="Batalkan Mutasi"
                description="Masukkan alasan pembatalan mutasi (minimal 10 karakter)."
                confirmText="Batalkan Mutasi"
                variant="danger"
                onConfirm={(reason) => {
                    router.post(
                        route('mutations.cancel', mutation.id),
                        { reason },
                        { onSuccess: () => setCancelOpen(false) },
                    );
                }}
            />
        </AppLayout>
    );
}
