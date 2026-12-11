import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { SelectField, TextareaField } from '@/components/form/inputs';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    RotateCcw,
    Send,
    XCircle,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

interface LoanDetail {
    id: number;
    number: string;
    status: string;
    status_label: string;
    reason: string;
    starts_on: string | null;
    due_on: string | null;
    is_overdue: boolean;
    owner_unit_name: string | null;
    borrower_unit_name: string | null;
    borrower_room_name: string | null;
    requester_name: string | null;
    decider_name: string | null;
    decision_reason: string | null;
    handed_over_at: string | null;
    returned_at: string | null;
    return_condition: string | null;
    return_condition_label: string | null;
    return_notes: string | null;
    asset: {
        id: number;
        inventory_code: string;
        name: string;
        status: string;
    } | null;
}

interface ShowProps {
    loan: LoanDetail;
    conditions: Array<{ value: string; label: string }>;
    can: {
        decide: boolean;
        hand_over: boolean;
        confirm_return: boolean;
        cancel: boolean;
    };
}

export default function LoansShow({ loan, conditions, can }: ShowProps) {
    const [approveOpen, setApproveOpen] = useState(false);
    const [rejectOpen, setRejectOpen] = useState(false);
    const [handOverOpen, setHandOverOpen] = useState(false);
    const [returnOpen, setReturnOpen] = useState(false);
    const [cancelOpen, setCancelOpen] = useState(false);

    const returnForm = useForm({
        return_condition: 'BAIK',
        return_notes: '',
    });

    const handleReturnSubmit = (e: FormEvent) => {
        e.preventDefault();
        returnForm.post(route('loans.confirm-return', loan.id), {
            onSuccess: () => setReturnOpen(false),
        });
    };

    return (
        <AppLayout>
            <Head title={`Peminjaman ${loan.number}`} />

            <PageHeader
                title={loan.number}
                description={`${loan.asset?.name || '-'} (${loan.asset?.inventory_code || '-'})`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('loans.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Peminjaman</span>
                            </Link>
                        </Button>
                        {can.decide && (
                            <>
                                <Button onClick={() => setApproveOpen(true)}>
                                    <CheckCircle2 className="h-4 w-4" />
                                    <span>Setujui</span>
                                </Button>
                                <Button
                                    variant="danger"
                                    onClick={() => setRejectOpen(true)}
                                >
                                    <XCircle className="h-4 w-4" />
                                    <span>Tolak</span>
                                </Button>
                            </>
                        )}
                        {can.hand_over && (
                            <Button onClick={() => setHandOverOpen(true)}>
                                <Send className="h-4 w-4" />
                                <span>Serahkan Aset</span>
                            </Button>
                        )}
                        {can.confirm_return && (
                            <Button onClick={() => setReturnOpen((v) => !v)}>
                                <RotateCcw className="h-4 w-4" />
                                <span>Konfirmasi Kembali</span>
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

            <div className="mb-4 flex flex-wrap items-center gap-2">
                <StatusBadge type="loan" value={loan.status} />
                {loan.is_overdue && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-[var(--color-danger-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-danger)]">
                        <AlertTriangle className="h-3.5 w-3.5" />
                        <span>Lewat tanggal kembali</span>
                    </span>
                )}
            </div>

            {returnOpen && can.confirm_return && (
                <Card className="mb-4 border-[var(--color-primary)] p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Konfirmasi Pengembalian Aset
                    </h2>
                    <form
                        onSubmit={handleReturnSubmit}
                        className="mt-4 space-y-3"
                    >
                        <SelectField
                            name="return_condition"
                            label="Kondisi Saat Dikembalikan"
                            required
                            value={returnForm.data.return_condition}
                            onValueChange={(v) =>
                                returnForm.setData('return_condition', v)
                            }
                            error={returnForm.errors.return_condition}
                            options={conditions}
                        />
                        <TextareaField
                            name="return_notes"
                            label="Catatan Pengembalian (Opsional)"
                            rows={2}
                            value={returnForm.data.return_notes}
                            onChange={(e) =>
                                returnForm.setData(
                                    'return_notes',
                                    e.target.value,
                                )
                            }
                        />
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setReturnOpen(false)}
                            >
                                Tutup
                            </Button>
                            <Button
                                type="submit"
                                disabled={returnForm.processing}
                            >
                                Simpan Pengembalian
                            </Button>
                        </div>
                    </form>
                </Card>
            )}

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <Card className="p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Informasi Peminjaman
                    </h2>
                    <dl className="mt-3 space-y-2 text-sm">
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Unit Pemilik
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {loan.owner_unit_name}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Unit Peminjam
                            </dt>
                            <dd className="font-medium text-[var(--color-text)]">
                                {loan.borrower_unit_name} (
                                {loan.borrower_room_name})
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Periode
                            </dt>
                            <dd className="text-[var(--color-text)]">
                                {loan.starts_on
                                    ? formatDate(loan.starts_on)
                                    : '-'}{' '}
                                s.d.{' '}
                                {loan.due_on ? formatDate(loan.due_on) : '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[var(--color-text-muted)]">
                                Pemohon
                            </dt>
                            <dd className="text-[var(--color-text)]">
                                {loan.requester_name}
                            </dd>
                        </div>
                        {loan.handed_over_at && (
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Diserahkan Pada
                                </dt>
                                <dd className="text-[var(--color-text)]">
                                    {formatDateTime(loan.handed_over_at)}
                                </dd>
                            </div>
                        )}
                        {loan.returned_at && (
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Dikembalikan Pada
                                </dt>
                                <dd className="text-[var(--color-text)]">
                                    {formatDateTime(loan.returned_at)} (
                                    {loan.return_condition_label})
                                </dd>
                            </div>
                        )}
                        <div>
                            <dt className="text-xs text-[var(--color-text-muted)]">
                                Keperluan
                            </dt>
                            <dd className="mt-1 text-[var(--color-text)]">
                                {loan.reason}
                            </dd>
                        </div>
                    </dl>
                </Card>

                {loan.asset && (
                    <Card className="p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Aset Dipinjam
                            </h2>
                            <Button size="sm" variant="secondary" asChild>
                                <Link
                                    href={route('assets.show', loan.asset.id)}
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
                                    {loan.asset.name}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Kode
                                </dt>
                                <dd className="font-mono text-[var(--color-text)]">
                                    {loan.asset.inventory_code}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Status Aset
                                </dt>
                                <dd>
                                    <StatusBadge
                                        type="asset"
                                        value={loan.asset.status}
                                    />
                                </dd>
                            </div>
                        </dl>
                    </Card>
                )}
            </div>

            <ConfirmDialog
                open={approveOpen}
                onOpenChange={setApproveOpen}
                title="Setujui Permintaan Peminjaman?"
                description="Setelah disetujui, aset dapat diserahterimakan ke unit peminjam."
                confirmText="Ya, Setujui"
                onConfirm={() =>
                    router.post(
                        route('loans.decide', loan.id),
                        { approve: true },
                        { onFinish: () => setApproveOpen(false) },
                    )
                }
            />

            <ReasonDialog
                open={rejectOpen}
                onOpenChange={setRejectOpen}
                title="Tolak Permintaan Peminjaman"
                description="Masukkan alasan penolakan (minimal 10 karakter)."
                confirmText="Tolak"
                variant="danger"
                onConfirm={(reason) =>
                    router.post(
                        route('loans.decide', loan.id),
                        { approve: false, reason },
                        { onSuccess: () => setRejectOpen(false) },
                    )
                }
            />

            <ConfirmDialog
                open={handOverOpen}
                onOpenChange={setHandOverOpen}
                title="Serahkan Aset ke Unit Peminjam?"
                description="Status aset akan berubah menjadi Dipinjam dan lokasi sementara dicatat pada ruangan peminjam."
                confirmText="Ya, Serahkan"
                onConfirm={() =>
                    router.post(
                        route('loans.hand-over', loan.id),
                        {},
                        { onFinish: () => setHandOverOpen(false) },
                    )
                }
            />

            <ReasonDialog
                open={cancelOpen}
                onOpenChange={setCancelOpen}
                title="Batalkan Peminjaman"
                description="Masukkan alasan pembatalan (minimal 10 karakter)."
                confirmText="Batalkan"
                variant="danger"
                onConfirm={(reason) =>
                    router.post(
                        route('loans.cancel', loan.id),
                        { reason },
                        { onSuccess: () => setCancelOpen(false) },
                    )
                }
            />
        </AppLayout>
    );
}
