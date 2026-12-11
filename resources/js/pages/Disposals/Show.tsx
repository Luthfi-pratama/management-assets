import {
    ApprovalStepper,
    type StepItem,
} from '@/components/display/approval-stepper';
import { PageHeader } from '@/components/display/page-header';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import {
    SelectField,
    TextareaField,
    inputClass,
} from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Download, Send } from 'lucide-react';
import { ChangeEvent, FormEvent, useState } from 'react';

interface DisposalItemRow {
    id: number;
    asset_id: number;
    asset_code: string | null;
    asset_name: string | null;
    unit_name: string | null;
    asset_status: string | null;
    acquisition_value: number;
    book_value_at_proposal: number;
    technical_recommendation: string | null;
    recommender_name: string | null;
    recommended_at: string | null;
}

interface DisposalDetail {
    id: number;
    number: string;
    reason_type: string;
    reason_type_label: string;
    description: string;
    status: string;
    status_label: string;
    requires_management: boolean;
    proposer_name: string | null;
    sk_number: string | null;
    sk_date: string | null;
    follow_up_type_label: string | null;
    follow_up_notes: string | null;
    finalized_at: string | null;
    items: DisposalItemRow[];
    approvals: Array<{
        id: number;
        step_label: string;
        decision: string;
        approver_name: string | null;
        on_behalf_of_name: string | null;
        reason: string | null;
    }>;
    attachments: Array<{
        id: number;
        original_name: string;
        download_url: string;
    }>;
}

interface ShowProps {
    disposal: DisposalDetail;
    options: {
        follow_up_types: Array<{ value: string; label: string }>;
    };
    can: {
        request_recommendations: boolean;
        recommend: boolean;
        submit: boolean;
        finalize: boolean;
    };
}

function RecommendInlineForm({
    disposalId,
    item,
}: {
    disposalId: number;
    item: DisposalItemRow;
}) {
    const [text, setText] = useState(item.technical_recommendation || '');
    const [saving, setSaving] = useState(false);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setSaving(true);
        router.post(
            route('disposals.items.recommend', [disposalId, item.id]),
            { technical_recommendation: text },
            { onFinish: () => setSaving(false) },
        );
    };

    return (
        <form onSubmit={handleSubmit} className="mt-2 space-y-2">
            <textarea
                rows={2}
                className={inputClass(false)}
                placeholder="Isi rekomendasi teknis (minimal 20 karakter)..."
                value={text}
                onChange={(e) => setText(e.target.value)}
            />
            <Button size="sm" type="submit" disabled={saving}>
                Simpan Rekomendasi
            </Button>
        </form>
    );
}

export default function DisposalsShow({ disposal, options, can }: ShowProps) {
    const skForm = useForm<{
        sk_number: string;
        sk_date: string;
        follow_up_type: string;
        follow_up_notes: string;
        sk_file: File | null;
    }>({
        sk_number: '',
        sk_date: new Date().toISOString().slice(0, 10),
        follow_up_type: 'PEMUSNAHAN',
        follow_up_notes: '',
        sk_file: null,
    });

    const steps: StepItem[] = [
        {
            title: 'Draf',
            status: disposal.status === 'DRAF' ? 'active' : 'completed',
            description: disposal.proposer_name || undefined,
        },
        {
            title: 'Rekomendasi Teknis',
            status:
                disposal.status === 'DRAF'
                    ? 'pending'
                    : disposal.status === 'MENUNGGU_REKOMENDASI_TEKNIS'
                      ? 'active'
                      : 'completed',
        },
        ...disposal.approvals.map((a) => ({
            title: a.step_label,
            status: (a.decision === 'DISETUJUI'
                ? 'completed'
                : a.decision === 'DITOLAK'
                  ? 'pending'
                  : 'active') as StepItem['status'],
            description: a.approver_name || 'Menunggu keputusan',
        })),
        {
            title: 'SK Penghapusan',
            status: disposal.finalized_at
                ? 'completed'
                : disposal.status === 'DISETUJUI'
                  ? 'active'
                  : 'pending',
            description: disposal.sk_number || undefined,
        },
    ];

    const handleFinalize = (e: FormEvent) => {
        e.preventDefault();
        skForm.post(route('disposals.finalize', disposal.id), {
            forceFormData: true,
        });
    };

    return (
        <AppLayout>
            <Head title={`Penghapusan ${disposal.number}`} />

            <PageHeader
                title={disposal.number}
                description={`${disposal.reason_type_label} • ${disposal.items.length} aset`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="secondary" asChild>
                            <Link href={route('disposals.index')}>
                                <ArrowLeft className="h-4 w-4" />
                                <span>Daftar Usulan</span>
                            </Link>
                        </Button>
                        <Button variant="secondary" asChild>
                            <a
                                href={route(
                                    'disposals.berita-acara',
                                    disposal.id,
                                )}
                            >
                                <Download className="h-4 w-4" />
                                <span>Berita Acara PDF</span>
                            </a>
                        </Button>
                        {can.request_recommendations && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route(
                                            'disposals.request-recommendations',
                                            disposal.id,
                                        ),
                                    )
                                }
                            >
                                <Send className="h-4 w-4" />
                                <span>Minta Rekomendasi Teknis</span>
                            </Button>
                        )}
                        {can.submit && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        route('disposals.submit', disposal.id),
                                    )
                                }
                            >
                                <Send className="h-4 w-4" />
                                <span>Ajukan Persetujuan</span>
                            </Button>
                        )}
                    </div>
                }
            />

            <div className="mb-4 flex items-center gap-2">
                <StatusBadge type="disposal" value={disposal.status} />
                {disposal.finalized_at && (
                    <span className="rounded-full bg-[var(--color-neutral-soft)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-neutral)]">
                        SK: {disposal.sk_number} (
                        {disposal.sk_date ? formatDate(disposal.sk_date) : '-'})
                    </span>
                )}
            </div>

            <Card className="mb-4 p-5">
                <ApprovalStepper steps={steps} />
            </Card>

            {can.finalize && (
                <Card className="mb-4 border-[var(--color-primary)] p-5">
                    <h2 className="text-base font-semibold text-[var(--color-text)]">
                        Catat SK Penghapusan & Finalisasi
                    </h2>
                    <form onSubmit={handleFinalize} className="mt-4 space-y-3">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <Field
                                label="Nomor SK"
                                required
                                error={skForm.errors.sk_number}
                            >
                                <input
                                    type="text"
                                    className={inputClass(
                                        Boolean(skForm.errors.sk_number),
                                    )}
                                    value={skForm.data.sk_number}
                                    onChange={(e) =>
                                        skForm.setData(
                                            'sk_number',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Tanggal SK"
                                required
                                error={skForm.errors.sk_date}
                            >
                                <input
                                    type="date"
                                    className={inputClass(
                                        Boolean(skForm.errors.sk_date),
                                    )}
                                    value={skForm.data.sk_date}
                                    onChange={(e) =>
                                        skForm.setData(
                                            'sk_date',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <SelectField
                                name="follow_up_type"
                                label="Bentuk Tindak Lanjut"
                                required
                                value={skForm.data.follow_up_type}
                                onValueChange={(v) =>
                                    skForm.setData('follow_up_type', v)
                                }
                                error={skForm.errors.follow_up_type}
                                options={options.follow_up_types}
                            />
                        </div>
                        <Field
                            label="Unggah Dokumen SK (PDF/JPG/PNG)"
                            required
                            error={skForm.errors.sk_file}
                        >
                            <input
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className={inputClass(
                                    Boolean(skForm.errors.sk_file),
                                )}
                                onChange={(e: ChangeEvent<HTMLInputElement>) =>
                                    skForm.setData(
                                        'sk_file',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </Field>
                        <TextareaField
                            name="follow_up_notes"
                            label="Catatan Tindak Lanjut (Opsional)"
                            rows={2}
                            value={skForm.data.follow_up_notes}
                            onChange={(e) =>
                                skForm.setData(
                                    'follow_up_notes',
                                    e.target.value,
                                )
                            }
                        />
                        <div className="flex justify-end">
                            <Button type="submit" disabled={skForm.processing}>
                                Simpan SK & Hapuskan Aset
                            </Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card className="p-5">
                <h2 className="text-base font-semibold text-[var(--color-text)]">
                    Daftar Aset dalam Usulan ({disposal.items.length})
                </h2>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">
                    {disposal.description}
                </p>

                <div className="mt-4 space-y-3">
                    {disposal.items.map((item) => (
                        <div
                            key={item.id}
                            className="rounded-[12px] border border-[var(--color-border)] p-4"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <Link
                                        href={route(
                                            'assets.show',
                                            item.asset_id,
                                        )}
                                        className="text-sm font-semibold text-[var(--color-text)] hover:underline"
                                    >
                                        {item.asset_name}
                                    </Link>
                                    <div className="text-xs text-[var(--color-text-muted)]">
                                        {item.asset_code} •{' '}
                                        {item.unit_name || '-'} • Nilai:{' '}
                                        {formatRupiah(item.acquisition_value)}
                                    </div>
                                </div>
                                <StatusBadge
                                    type="asset"
                                    value={item.asset_status}
                                />
                            </div>

                            {item.technical_recommendation && (
                                <div className="mt-2 rounded-[8px] bg-[var(--color-surface-muted)] p-2.5 text-xs">
                                    <span className="font-semibold">
                                        Rekomendasi Teknis (
                                        {item.recommender_name || '-'}):
                                    </span>{' '}
                                    {item.technical_recommendation}
                                </div>
                            )}

                            {can.recommend && (
                                <RecommendInlineForm
                                    disposalId={disposal.id}
                                    item={item}
                                />
                            )}
                        </div>
                    ))}
                </div>
            </Card>
        </AppLayout>
    );
}
