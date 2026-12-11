import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Timeline, type TimelineItem } from '@/components/display/timeline';
import { Field } from '@/components/form/field';
import {
    SelectField,
    TextareaField,
    inputClass,
} from '@/components/form/inputs';
import { MoneyField } from '@/components/form/money-field';
import { ReasonDialog } from '@/components/form/reason-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Download,
    Play,
    RotateCcw,
    ShieldAlert,
    UserCheck,
    Wrench,
    XCircle,
} from 'lucide-react';
import { ChangeEvent, FormEvent, useState } from 'react';

interface TicketDetail {
    id: number;
    number: string;
    urgency: string;
    urgency_label: string;
    symptom: string;
    usability: string;
    usability_label: string;
    status: string;
    status_label: string;
    technician_field: string;
    technician_field_label: string;
    assigned_to: number | null;
    assignee_name: string | null;
    reporter_name: string | null;
    response_due_at: string | null;
    resolution_due_at: string | null;
    responded_at: string | null;
    started_at: string | null;
    completed_at: string | null;
    closed_at: string | null;
    cancelled_reason: string | null;
    diagnosis: string | null;
    action_taken: string | null;
    spare_parts: string | null;
    cost: number;
    vendor_id: number | null;
    vendor_name: string | null;
    sent_to_vendor_at: string | null;
    returned_from_vendor_at: string | null;
    function_test_result: string | null;
    function_test_result_label: string | null;
    reopened_count: number;
    is_sla_breached: boolean;
    created_at: string | null;
    asset: {
        id: number;
        inventory_code: string;
        name: string;
        status: string;
        condition: string;
        unit_name: string | null;
        room_name: string | null;
        subcategory_name: string | null;
        warranty_active: boolean;
        warranty_ends_on: string | null;
        vendor_name: string | null;
        vendor_phone: string | null;
        vendor_contact: string | null;
    } | null;
    histories: Array<{
        id: number;
        from_status: string | null;
        to_status: string;
        to_status_label: string;
        note: string | null;
        changed_by_name: string;
        created_at: string | null;
    }>;
    attachments: Array<{
        id: number;
        category: string;
        original_name: string;
        size: number;
        uploader_name: string | null;
        created_at: string | null;
        download_url: string;
    }>;
}

interface ShowProps {
    ticket: TicketDetail;
    technicians: Array<{ id: number; name: string }>;
    vendors: Array<{ id: number; name: string; phone: string | null }>;
    options: {
        function_test_results: Array<{ value: string; label: string }>;
        conditions: Array<{ value: string; label: string }>;
    };
    can: {
        claim: boolean;
        assign: boolean;
        start: boolean;
        update_work: boolean;
        complete: boolean;
        confirm: boolean;
        reopen: boolean;
        cancel: boolean;
        propose_disposal?: boolean;
    };
}

export default function TicketsShow({
    ticket,
    technicians,
    vendors,
    options,
    can,
}: ShowProps) {
    const [selectedAssignee, setSelectedAssignee] = useState<string>(
        ticket.assigned_to ? String(ticket.assigned_to) : '',
    );
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [cancelOpen, setCancelOpen] = useState(false);
    const [reopenOpen, setReopenOpen] = useState(false);
    const [completeOpen, setCompleteOpen] = useState(false);

    const workForm = useForm({
        status: ticket.status,
        diagnosis: ticket.diagnosis || '',
        action_taken: ticket.action_taken || '',
        spare_parts: ticket.spare_parts || '',
        cost: ticket.cost || 0,
        vendor_id: ticket.vendor_id ? String(ticket.vendor_id) : '',
        sent_to_vendor_at: ticket.sent_to_vendor_at
            ? ticket.sent_to_vendor_at.slice(0, 10)
            : '',
        returned_from_vendor_at: ticket.returned_from_vendor_at
            ? ticket.returned_from_vendor_at.slice(0, 10)
            : '',
        note: '',
    });

    const completeForm = useForm<{
        function_test_result: string;
        final_condition: string;
        diagnosis: string;
        action_taken: string;
        spare_parts: string;
        cost: number;
        attachment: File | null;
    }>({
        function_test_result: 'LAIK',
        final_condition: 'BAIK',
        diagnosis: ticket.diagnosis || '',
        action_taken: ticket.action_taken || '',
        spare_parts: ticket.spare_parts || '',
        cost: ticket.cost || 0,
        attachment: null,
    });

    const timelineItems: TimelineItem[] = ticket.histories.map((h) => ({
        title: h.to_status_label,
        at: h.created_at ? formatDateTime(h.created_at) : '-',
        by: h.changed_by_name,
        description: h.note || undefined,
        variant:
            h.to_status === 'DIBATALKAN'
                ? 'danger'
                : h.to_status === 'SELESAI' || h.to_status === 'DITUTUP'
                  ? 'success'
                  : 'info',
    }));

    const handleWorkSubmit = (e: FormEvent) => {
        e.preventDefault();
        workForm.post(route('tickets.work', ticket.id));
    };

    const handleCompleteSubmit = (e: FormEvent) => {
        e.preventDefault();
        completeForm.post(route('tickets.complete', ticket.id), {
            forceFormData: true,
            onSuccess: () => setCompleteOpen(false),
        });
    };

    return (
        <AppLayout>
            <Head title={`Tiket ${ticket.number}`} />

            <PageHeader
                title={ticket.number}
                description={`${ticket.asset?.name || '-'} (${ticket.asset?.inventory_code || '-'}) • ${ticket.technician_field_label}`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('tickets.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Tiket</span>
                            </Link>
                        </Button>
                        {can.propose_disposal && ticket.asset && (
                            <Button variant="secondary" asChild>
                                <Link
                                    href={route('disposals.create', {
                                        asset_id: ticket.asset.id,
                                    })}
                                >
                                    <span>Usulkan Penghapusan</span>
                                </Link>
                            </Button>
                        )}
                        {can.claim && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('tickets.claim', ticket.id),
                                    )
                                }
                            >
                                <UserCheck className="h-4 w-4" />
                                <span>Ambil Tiket</span>
                            </Button>
                        )}
                        {can.start && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('tickets.start', ticket.id),
                                    )
                                }
                            >
                                <Play className="h-4 w-4" />
                                <span>Mulai Pengerjaan</span>
                            </Button>
                        )}
                        {can.complete && (
                            <Button onClick={() => setCompleteOpen((v) => !v)}>
                                <CheckCircle2 className="h-4 w-4" />
                                <span>Selesaikan Perbaikan</span>
                            </Button>
                        )}
                        {can.confirm && (
                            <Button onClick={() => setConfirmOpen(true)}>
                                <CheckCircle2 className="h-4 w-4" />
                                <span>Konfirmasi & Tutup</span>
                            </Button>
                        )}
                        {can.reopen && (
                            <Button
                                variant="secondary"
                                onClick={() => setReopenOpen(true)}
                            >
                                <RotateCcw className="h-4 w-4" />
                                <span>Buka Kembali</span>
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
                <StatusBadge type="ticket" value={ticket.status} />
                <StatusBadge type="urgency" value={ticket.urgency} />
                {ticket.is_sla_breached && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-[var(--color-danger-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-danger)]">
                        <AlertTriangle className="h-3.5 w-3.5" />
                        <span>Lewat SLA</span>
                    </span>
                )}
            </div>

            {ticket.asset?.warranty_active && (
                <Card className="mb-4 border-[var(--color-warning)] bg-[var(--color-warning-soft)] p-4">
                    <div className="flex items-start gap-3">
                        <ShieldAlert className="mt-0.5 h-5 w-5 text-[var(--color-warning)]" />
                        <div className="text-sm text-[var(--color-text)]">
                            <div className="font-semibold">
                                Aset Masih Dalam Masa Garansi (s.d.{' '}
                                {formatDate(ticket.asset.warranty_ends_on)})
                            </div>
                            <div className="mt-1 text-xs text-[var(--color-text-secondary)]">
                                Vendor: {ticket.asset.vendor_name || '-'} • PIC:{' '}
                                {ticket.asset.vendor_contact || '-'} • Telp:{' '}
                                {ticket.asset.vendor_phone || '-'}
                            </div>
                        </div>
                    </div>
                </Card>
            )}

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div className="space-y-4 lg:col-span-5">
                    <Card className="p-5">
                        <h2 className="text-base font-semibold text-[var(--color-text)]">
                            Informasi Laporan & SLA
                        </h2>
                        <dl className="mt-4 space-y-2.5 text-sm">
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Pelapor
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {ticket.reporter_name || '-'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Teknisi
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {ticket.assignee_name || 'Belum ditugaskan'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Kelayakan Pakai
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {ticket.usability_label}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Batas Respon SLA
                                </dt>
                                <dd className="flex items-center gap-1 font-medium text-[var(--color-text)]">
                                    <Clock className="h-3.5 w-3.5 text-[var(--color-text-muted)]" />
                                    <span>
                                        {ticket.response_due_at
                                            ? formatDateTime(
                                                  ticket.response_due_at,
                                              )
                                            : '-'}
                                    </span>
                                </dd>
                            </div>
                            <div className="flex justify-between gap-2">
                                <dt className="text-[var(--color-text-muted)]">
                                    Batas Selesai SLA
                                </dt>
                                <dd className="font-medium text-[var(--color-text)]">
                                    {ticket.resolution_due_at
                                        ? formatDateTime(
                                              ticket.resolution_due_at,
                                          )
                                        : '-'}
                                </dd>
                            </div>
                            {ticket.responded_at && (
                                <div className="flex justify-between gap-2">
                                    <dt className="text-[var(--color-text-muted)]">
                                        Direspon Pada
                                    </dt>
                                    <dd className="font-medium text-[var(--color-text)]">
                                        {formatDateTime(ticket.responded_at)}
                                    </dd>
                                </div>
                            )}
                            {ticket.function_test_result_label && (
                                <div className="flex justify-between gap-2">
                                    <dt className="text-[var(--color-text-muted)]">
                                        Hasil Uji Fungsi
                                    </dt>
                                    <dd className="font-semibold text-[var(--color-text)]">
                                        {ticket.function_test_result_label}
                                    </dd>
                                </div>
                            )}
                        </dl>

                        <div className="mt-4 rounded-[12px] bg-[var(--color-surface-muted)] p-3">
                            <div className="text-xs font-medium text-[var(--color-text-muted)]">
                                Gejala Kerusakan
                            </div>
                            <p className="mt-1 whitespace-pre-line text-sm text-[var(--color-text)]">
                                {ticket.symptom}
                            </p>
                        </div>
                    </Card>

                    {ticket.asset && (
                        <Card className="p-5">
                            <div className="flex items-center justify-between">
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    Aset Terkait
                                </h2>
                                <Button variant="secondary" size="sm" asChild>
                                    <Link
                                        href={route(
                                            'assets.show',
                                            ticket.asset.id,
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
                                        {ticket.asset.name}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-[var(--color-text-muted)]">
                                        Kode
                                    </dt>
                                    <dd className="font-mono text-[var(--color-text)]">
                                        {ticket.asset.inventory_code}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-[var(--color-text-muted)]">
                                        Lokasi
                                    </dt>
                                    <dd className="text-[var(--color-text)]">
                                        {ticket.asset.room_name || '-'} (
                                        {ticket.asset.unit_name || '-'})
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-2">
                                    <dt className="text-[var(--color-text-muted)]">
                                        Status Aset
                                    </dt>
                                    <dd>
                                        <StatusBadge
                                            type="asset"
                                            value={ticket.asset.status}
                                        />
                                    </dd>
                                </div>
                            </dl>
                        </Card>
                    )}

                    {can.assign && technicians.length > 0 && (
                        <Card className="p-5">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Penugasan Koordinator
                            </h2>
                            <div className="mt-3 flex items-end gap-2">
                                <div className="flex-1">
                                    <SelectField
                                        name="assigned_to"
                                        label="Teknisi"
                                        value={selectedAssignee}
                                        onValueChange={setSelectedAssignee}
                                        placeholder="Pilih teknisi..."
                                        options={technicians.map((tech) => ({
                                            value: String(tech.id),
                                            label: tech.name,
                                        }))}
                                    />
                                </div>
                                <Button
                                    disabled={!selectedAssignee}
                                    onClick={() =>
                                        router.post(
                                            route('tickets.assign', ticket.id),
                                            {
                                                assigned_to:
                                                    Number(selectedAssignee),
                                            },
                                        )
                                    }
                                >
                                    Tugaskan
                                </Button>
                            </div>
                        </Card>
                    )}
                </div>

                <div className="space-y-4 lg:col-span-7">
                    {completeOpen && can.complete && (
                        <Card className="border-[var(--color-primary)] p-5">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Selesaikan Perbaikan & Uji Fungsi
                            </h2>
                            <form
                                onSubmit={handleCompleteSubmit}
                                className="mt-4 space-y-3"
                            >
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <SelectField
                                        name="function_test_result"
                                        label="Hasil Uji Fungsi"
                                        required
                                        value={
                                            completeForm.data
                                                .function_test_result
                                        }
                                        onValueChange={(val) =>
                                            completeForm.setData(
                                                'function_test_result',
                                                val,
                                            )
                                        }
                                        error={
                                            completeForm.errors
                                                .function_test_result
                                        }
                                        options={options.function_test_results}
                                    />
                                    <SelectField
                                        name="final_condition"
                                        label="Kondisi Akhir Aset"
                                        required
                                        value={
                                            completeForm.data.final_condition
                                        }
                                        onValueChange={(val) =>
                                            completeForm.setData(
                                                'final_condition',
                                                val,
                                            )
                                        }
                                        error={
                                            completeForm.errors.final_condition
                                        }
                                        options={options.conditions}
                                    />
                                </div>
                                <Field
                                    label="Lampiran Berita Acara / Foto (Opsional)"
                                    error={completeForm.errors.attachment}
                                >
                                    <input
                                        type="file"
                                        className={inputClass(
                                            Boolean(
                                                completeForm.errors.attachment,
                                            ),
                                        )}
                                        onChange={(
                                            e: ChangeEvent<HTMLInputElement>,
                                        ) =>
                                            completeForm.setData(
                                                'attachment',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() => setCompleteOpen(false)}
                                    >
                                        Tutup
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={completeForm.processing}
                                    >
                                        Simpan & Selesaikan
                                    </Button>
                                </div>
                            </form>
                        </Card>
                    )}

                    {can.update_work ? (
                        <Card className="p-5">
                            <div className="flex items-center gap-2">
                                <Wrench className="h-4 w-4 text-[var(--color-primary)]" />
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    Catatan Kerja Teknisi
                                </h2>
                            </div>
                            <form
                                onSubmit={handleWorkSubmit}
                                className="mt-4 space-y-3"
                            >
                                <SelectField
                                    name="status"
                                    label="Status Pengerjaan"
                                    value={workForm.data.status}
                                    onValueChange={(val) =>
                                        workForm.setData('status', val)
                                    }
                                    error={workForm.errors.status}
                                    options={[
                                        {
                                            value: 'DIKERJAKAN',
                                            label: 'Dikerjakan',
                                        },
                                        {
                                            value: 'MENUNGGU_SUKU_CADANG',
                                            label: 'Menunggu Suku Cadang',
                                        },
                                        {
                                            value: 'DI_VENDOR',
                                            label: 'Di Vendor',
                                        },
                                    ]}
                                />

                                <TextareaField
                                    name="diagnosis"
                                    label="Diagnosa"
                                    rows={2}
                                    value={workForm.data.diagnosis}
                                    onChange={(e) =>
                                        workForm.setData(
                                            'diagnosis',
                                            e.target.value,
                                        )
                                    }
                                    error={workForm.errors.diagnosis}
                                />

                                <TextareaField
                                    name="action_taken"
                                    label="Tindakan Perbaikan"
                                    rows={2}
                                    value={workForm.data.action_taken}
                                    onChange={(e) =>
                                        workForm.setData(
                                            'action_taken',
                                            e.target.value,
                                        )
                                    }
                                    error={workForm.errors.action_taken}
                                />

                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <Field
                                        label="Suku Cadang"
                                        error={workForm.errors.spare_parts}
                                    >
                                        <input
                                            type="text"
                                            className={inputClass(
                                                Boolean(
                                                    workForm.errors.spare_parts,
                                                ),
                                            )}
                                            value={workForm.data.spare_parts}
                                            onChange={(e) =>
                                                workForm.setData(
                                                    'spare_parts',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <MoneyField
                                        label="Biaya Aktual"
                                        value={workForm.data.cost}
                                        onValueChange={(val) =>
                                            workForm.setData('cost', val)
                                        }
                                        error={workForm.errors.cost}
                                    />
                                </div>

                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <SelectField
                                        name="vendor_id"
                                        label="Vendor Perbaikan"
                                        value={workForm.data.vendor_id}
                                        onValueChange={(val) =>
                                            workForm.setData('vendor_id', val)
                                        }
                                        error={workForm.errors.vendor_id}
                                        placeholder="Internal / Tanpa Vendor"
                                        options={vendors.map((v) => ({
                                            value: String(v.id),
                                            label: v.name,
                                        }))}
                                    />
                                    <Field
                                        label="Kirim Vendor"
                                        error={
                                            workForm.errors.sent_to_vendor_at
                                        }
                                    >
                                        <input
                                            type="date"
                                            className={inputClass(
                                                Boolean(
                                                    workForm.errors
                                                        .sent_to_vendor_at,
                                                ),
                                            )}
                                            value={
                                                workForm.data.sent_to_vendor_at
                                            }
                                            onChange={(e) =>
                                                workForm.setData(
                                                    'sent_to_vendor_at',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Kembali Vendor"
                                        error={
                                            workForm.errors
                                                .returned_from_vendor_at
                                        }
                                    >
                                        <input
                                            type="date"
                                            className={inputClass(
                                                Boolean(
                                                    workForm.errors
                                                        .returned_from_vendor_at,
                                                ),
                                            )}
                                            value={
                                                workForm.data
                                                    .returned_from_vendor_at
                                            }
                                            onChange={(e) =>
                                                workForm.setData(
                                                    'returned_from_vendor_at',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </div>

                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        disabled={workForm.processing}
                                    >
                                        Simpan Catatan Kerja
                                    </Button>
                                </div>
                            </form>
                        </Card>
                    ) : (
                        (ticket.diagnosis ||
                            ticket.action_taken ||
                            ticket.spare_parts ||
                            ticket.cost > 0) && (
                            <Card className="p-5">
                                <h2 className="text-base font-semibold text-[var(--color-text)]">
                                    Hasil Penanganan Teknisi
                                </h2>
                                <dl className="mt-3 space-y-2 text-sm">
                                    <div>
                                        <dt className="text-xs text-[var(--color-text-muted)]">
                                            Diagnosa
                                        </dt>
                                        <dd className="text-[var(--color-text)]">
                                            {ticket.diagnosis || '-'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[var(--color-text-muted)]">
                                            Tindakan
                                        </dt>
                                        <dd className="text-[var(--color-text)]">
                                            {ticket.action_taken || '-'}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[var(--color-text-muted)]">
                                            Suku Cadang & Biaya
                                        </dt>
                                        <dd className="text-[var(--color-text)]">
                                            {ticket.spare_parts || '-'} •{' '}
                                            {formatRupiah(ticket.cost)}
                                        </dd>
                                    </div>
                                </dl>
                            </Card>
                        )
                    )}

                    {ticket.attachments.length > 0 && (
                        <Card className="p-5">
                            <h2 className="text-base font-semibold text-[var(--color-text)]">
                                Lampiran ({ticket.attachments.length})
                            </h2>
                            <div className="mt-3 space-y-2">
                                {ticket.attachments.map((att) => (
                                    <div
                                        key={att.id}
                                        className="flex items-center justify-between rounded-[12px] border border-[var(--color-border)] p-3"
                                    >
                                        <div>
                                            <div className="text-sm font-medium text-[var(--color-text)]">
                                                {att.original_name}
                                            </div>
                                            <div className="text-xs text-[var(--color-text-muted)]">
                                                {att.category} •{' '}
                                                {att.uploader_name || '-'}
                                            </div>
                                        </div>
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            asChild
                                        >
                                            <a href={att.download_url}>
                                                <Download className="h-3.5 w-3.5" />
                                                <span>Unduh</span>
                                            </a>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        </Card>
                    )}

                    <Card className="p-5">
                        <h2 className="mb-4 text-base font-semibold text-[var(--color-text)]">
                            Riwayat Status Tiket
                        </h2>
                        <Timeline items={timelineItems} />
                    </Card>
                </div>
            </div>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title="Konfirmasi & Tutup Tiket?"
                description="Dengan mengonfirmasi, Anda menyatakan alat telah selesai ditangani dan tiket akan ditutup."
                confirmText="Ya, Tutup Tiket"
                onConfirm={() => {
                    router.post(
                        route('tickets.confirm', ticket.id),
                        {},
                        { onFinish: () => setConfirmOpen(false) },
                    );
                }}
            />

            <ReasonDialog
                open={cancelOpen}
                onOpenChange={setCancelOpen}
                title="Batalkan Tiket Kerusakan"
                description="Masukkan alasan pembatalan tiket (minimal 10 karakter)."
                confirmText="Batalkan Tiket"
                variant="danger"
                onConfirm={(reason) => {
                    router.post(
                        route('tickets.cancel', ticket.id),
                        { reason },
                        { onSuccess: () => setCancelOpen(false) },
                    );
                }}
            />

            <ReasonDialog
                open={reopenOpen}
                onOpenChange={setReopenOpen}
                title="Buka Kembali Tiket"
                description="Masukkan alasan membuka kembali tiket yang sudah ditutup (minimal 10 karakter)."
                confirmText="Buka Kembali"
                variant="primary"
                onConfirm={(reason) => {
                    router.post(
                        route('tickets.reopen', ticket.id),
                        { reason },
                        { onSuccess: () => setReopenOpen(false) },
                    );
                }}
            />
        </AppLayout>
    );
}
