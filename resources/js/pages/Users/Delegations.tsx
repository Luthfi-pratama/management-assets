import { DataTable, type Column } from '@/components/data/data-table';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import { SelectField } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Drawer } from '@/components/ui/drawer';
import { useCan } from '@/hooks/use-can';
import { AppLayout } from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { StatusVariant } from '@/lib/status';
import { Paginator } from '@/types/models';
import { Head, router, useForm } from '@inertiajs/react';
import { Plus, XCircle } from 'lucide-react';
import { FormEvent, useState } from 'react';

type DelegationState = 'BERLAKU' | 'TERJADWAL' | 'BERAKHIR' | 'DIBATALKAN';

interface PersonRef {
    id: number;
    name: string;
    username: string;
}

interface DelegationRow {
    id: number;
    delegator: PersonRef | null;
    delegate: PersonRef | null;
    starts_on: string;
    ends_on: string;
    reason: string;
    is_active: boolean;
    state: DelegationState;
    can_cancel: boolean;
}

interface Props {
    delegations: Paginator<DelegationRow>;
    managesAll: boolean;
    options: { delegators: PersonRef[]; delegates: PersonRef[] };
}

const STATE_META: Record<
    DelegationState,
    { label: string; variant: StatusVariant }
> = {
    BERLAKU: { label: 'Berlaku', variant: 'success' },
    TERJADWAL: { label: 'Terjadwal', variant: 'info' },
    BERAKHIR: { label: 'Berakhir', variant: 'neutral' },
    DIBATALKAN: { label: 'Dibatalkan', variant: 'danger' },
};

const today = () => new Date().toLocaleDateString('en-CA');

export default function Delegations({
    delegations,
    managesAll,
    options,
}: Props) {
    const { can } = useCan();
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [cancelling, setCancelling] = useState<DelegationRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const form = useForm({
        delegator_id: managesAll ? '' : String(options.delegators[0]?.id ?? ''),
        delegate_id: '',
        starts_on: today(),
        ends_on: today(),
        reason: '',
    });

    const personOption = (person: PersonRef) => ({
        value: person.id,
        label: `${person.name} (@${person.username})`,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('delegations.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setDrawerOpen(false);
            },
        });
    };

    const cancel = () => {
        if (!cancelling) return;
        setProcessing(true);
        router.patch(
            route('delegations.cancel', cancelling.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setCancelling(null);
                },
            },
        );
    };

    const columns: Column<DelegationRow>[] = [
        {
            header: 'Pemberi → Penerima',
            cell: (row) => (
                <div>
                    <div className="font-medium">{row.delegator?.name}</div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        a.n. diberikan kepada {row.delegate?.name}
                    </div>
                </div>
            ),
        },
        {
            header: 'Periode',
            cell: (row) => (
                <span className="tabular-nums text-[var(--color-text-secondary)]">
                    {formatDate(row.starts_on)} – {formatDate(row.ends_on)}
                </span>
            ),
        },
        { header: 'Alasan', accessorKey: 'reason' },
        {
            header: 'Status',
            cell: (row) => (
                <StatusBadge
                    value={row.state}
                    label={STATE_META[row.state].label}
                    variant={STATE_META[row.state].variant}
                />
            ),
        },
        {
            header: '',
            className: 'w-12 text-right',
            cell: (row) =>
                row.can_cancel && (
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Batalkan delegasi"
                        title="Batalkan"
                        onClick={() => setCancelling(row)}
                    >
                        <XCircle className="h-4 w-4" />
                    </Button>
                ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Delegasi Persetujuan" />

            <PageHeader
                title="Delegasi Persetujuan"
                description="Plt/Plh: limpahkan wewenang persetujuan untuk periode tertentu. Persetujuan oleh penerima dicatat atas nama pemberi."
                actions={
                    <Button
                        variant="primary"
                        onClick={() => setDrawerOpen(true)}
                    >
                        <Plus className="h-4 w-4" />
                        Buat Delegasi
                    </Button>
                }
            />

            {can('user.manage') && (
                <div className="mb-5">
                    <PillTabs
                        ariaLabel="Menu pengguna"
                        activeKey="delegations"
                        tabs={[
                            {
                                key: 'users',
                                label: 'Pengguna',
                                href: route('users.index'),
                            },
                            {
                                key: 'delegations',
                                label: 'Delegasi Persetujuan',
                                href: route('delegations.index'),
                            },
                        ]}
                    />
                </div>
            )}

            <DataTable
                columns={columns}
                paginator={delegations}
                emptyText="Belum ada delegasi."
                mobileCardRender={(row) => (
                    <Card className="space-y-2 p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div>
                                <div className="font-medium">
                                    {row.delegator?.name}
                                </div>
                                <div className="text-xs text-[var(--color-text-muted)]">
                                    → {row.delegate?.name}
                                </div>
                            </div>
                            <StatusBadge
                                value={row.state}
                                label={STATE_META[row.state].label}
                                variant={STATE_META[row.state].variant}
                            />
                        </div>
                        <div className="text-xs text-[var(--color-text-secondary)]">
                            {formatDate(row.starts_on)} –{' '}
                            {formatDate(row.ends_on)} · {row.reason}
                        </div>
                        {row.can_cancel && (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => setCancelling(row)}
                            >
                                Batalkan
                            </Button>
                        )}
                    </Card>
                )}
            />

            <Drawer
                open={drawerOpen}
                onOpenChange={setDrawerOpen}
                title="Buat Delegasi"
                description="Penerima dapat menyetujui atas nama pemberi selama periode berlaku."
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setDrawerOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            variant="primary"
                            type="submit"
                            form="delegation-form"
                            loading={form.processing}
                        >
                            Simpan
                        </Button>
                    </>
                }
            >
                <form
                    id="delegation-form"
                    onSubmit={submit}
                    className="space-y-4"
                >
                    <SelectField
                        name="delegator_id"
                        label="Pemberi delegasi"
                        required
                        disabled={!managesAll}
                        options={options.delegators.map(personOption)}
                        value={form.data.delegator_id}
                        error={form.errors.delegator_id}
                        onValueChange={(value) =>
                            form.setData('delegator_id', value)
                        }
                    />
                    <SelectField
                        name="delegate_id"
                        label="Penerima delegasi"
                        required
                        options={options.delegates
                            .filter(
                                (person) =>
                                    String(person.id) !==
                                    form.data.delegator_id,
                            )
                            .map(personOption)}
                        value={form.data.delegate_id}
                        error={form.errors.delegate_id}
                        onValueChange={(value) =>
                            form.setData('delegate_id', value)
                        }
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            name="starts_on"
                            label="Mulai"
                            type="date"
                            required
                            min={today()}
                            value={form.data.starts_on}
                            error={form.errors.starts_on}
                            onChange={(e) =>
                                form.setData('starts_on', e.target.value)
                            }
                        />
                        <Field
                            name="ends_on"
                            label="Selesai"
                            type="date"
                            required
                            min={form.data.starts_on}
                            value={form.data.ends_on}
                            error={form.errors.ends_on}
                            onChange={(e) =>
                                form.setData('ends_on', e.target.value)
                            }
                        />
                    </div>
                    <Field
                        name="reason"
                        label="Alasan"
                        required
                        placeholder="Cuti tahunan, dinas luar…"
                        value={form.data.reason}
                        error={form.errors.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                </form>
            </Drawer>

            <ConfirmDialog
                open={cancelling !== null}
                onOpenChange={(open) => !open && setCancelling(null)}
                variant="danger"
                loading={processing}
                title="Batalkan delegasi?"
                description={`Delegasi dari ${cancelling?.delegator?.name} kepada ${cancelling?.delegate?.name} berhenti berlaku sekarang.`}
                confirmText="Batalkan delegasi"
                onConfirm={cancel}
            />
        </AppLayout>
    );
}
