import { DataTable, type Column } from '@/components/data/data-table';
import {
    FilterSelect,
    STATUS_FILTER_OPTIONS,
} from '@/components/data/filter-select';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { StatusBadge } from '@/components/display/status-badge';
import { Field } from '@/components/form/field';
import {
    CheckboxGroup,
    SelectField,
    ToggleField,
} from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Drawer } from '@/components/ui/drawer';
import { useFilters } from '@/hooks/use-filters';
import { AppLayout } from '@/layouts/app-layout';
import { formatDateTime } from '@/lib/format';
import { PageProps, Paginator } from '@/types/models';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Copy,
    KeyRound,
    Lock,
    Pencil,
    Plus,
    UserCheck,
    UserX,
} from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
import { toast } from 'sonner';

interface UserRow {
    id: number;
    name: string;
    username: string;
    email: string;
    nip: string | null;
    phone: string | null;
    is_active: boolean;
    is_locked: boolean;
    must_change_password: boolean;
    last_login_at: string | null;
    roles: string[];
    units: Array<{ id: number; code: string; name: string }>;
    technician_field: string | null;
    is_ticket_coordinator: boolean;
}

interface Props {
    users: Paginator<UserRow>;
    filters: { q: string; role: string; status: string };
    options: {
        roles: string[];
        units: Array<{ id: number; code: string; name: string }>;
        technician_fields: Array<{ value: string; label: string }>;
    };
}

export const ROLE_LABELS: Record<string, string> = {
    SUPER_ADMIN: 'Super Admin',
    ADMIN_ASET: 'Admin Aset',
    PENANGGUNG_JAWAB_UNIT: 'Penanggung Jawab Unit',
    STAF_UNIT: 'Staf Unit',
    TEKNISI_PEMELIHARAAN: 'Teknisi Pemeliharaan',
    PEJABAT_PERSETUJUAN: 'Pejabat Persetujuan',
    MANAJEMEN: 'Manajemen',
    AUDITOR: 'Auditor',
};

const UNIT_ROLES = ['PENANGGUNG_JAWAB_UNIT', 'STAF_UNIT'];

type UserForm = {
    name: string;
    username: string;
    email: string;
    nip: string;
    phone: string;
    roles: string[];
    unit_ids: number[];
    technician_field: string;
    is_ticket_coordinator: boolean;
};

const EMPTY_FORM: UserForm = {
    name: '',
    username: '',
    email: '',
    nip: '',
    phone: '',
    roles: [],
    unit_ids: [],
    technician_field: '',
    is_ticket_coordinator: false,
};

type PendingAction =
    { type: 'status'; user: UserRow } | { type: 'reset'; user: UserRow } | null;

export default function UsersIndex({
    users,
    filters: initialFilters,
    options,
}: Props) {
    const { auth, flash } = usePage<
        PageProps<{
            flash?: {
                temporary_password?: { username: string; password: string };
            };
        }>
    >().props;
    const { filters, setFilter } = useFilters(
        route('users.index'),
        initialFilters,
    );
    const [editing, setEditing] = useState<UserRow | null>(null);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [pending, setPending] = useState<PendingAction>(null);
    const [processing, setProcessing] = useState(false);
    const [credential, setCredential] = useState<{
        username: string;
        password: string;
    } | null>(null);

    const form = useForm<UserForm>(EMPTY_FORM);
    const isTechnician = form.data.roles.includes('TEKNISI_PEMELIHARAAN');
    const needsUnit = form.data.roles.some((role) => UNIT_ROLES.includes(role));

    const temporaryPassword = (
        flash as
            | { temporary_password?: { username: string; password: string } }
            | undefined
    )?.temporary_password;

    useEffect(() => {
        if (temporaryPassword) {
            setCredential(temporaryPassword);
        }
    }, [temporaryPassword]);

    const openCreate = () => {
        setEditing(null);
        form.clearErrors();
        form.setData(EMPTY_FORM);
        setDrawerOpen(true);
    };

    const openEdit = (user: UserRow) => {
        setEditing(user);
        form.clearErrors();
        form.setData({
            name: user.name,
            username: user.username,
            email: user.email,
            nip: user.nip ?? '',
            phone: user.phone ?? '',
            roles: user.roles,
            unit_ids: user.units.map((unit) => unit.id),
            technician_field: user.technician_field ?? '',
            is_ticket_coordinator: user.is_ticket_coordinator,
        });
        setDrawerOpen(true);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const visitOptions = {
            preserveScroll: true,
            onSuccess: () => setDrawerOpen(false),
        };
        if (editing) {
            form.put(route('users.update', editing.id), visitOptions);
        } else {
            form.post(route('users.store'), visitOptions);
        }
    };

    const confirmPending = () => {
        if (!pending) return;
        setProcessing(true);
        const done = {
            preserveScroll: true,
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
            onError: (errors: Record<string, string>) =>
                toast.error(Object.values(errors)[0]),
        };
        if (pending.type === 'status') {
            router.patch(
                route('users.status', pending.user.id),
                { is_active: !pending.user.is_active },
                done,
            );
        } else {
            router.post(
                route('users.reset-password', pending.user.id),
                {},
                done,
            );
        }
    };

    const columns: Column<UserRow>[] = [
        {
            header: 'Pengguna',
            cell: (user) => (
                <div>
                    <div className="font-medium">{user.name}</div>
                    <div className="text-xs text-[var(--color-text-muted)]">
                        @{user.username} · {user.email}
                    </div>
                </div>
            ),
        },
        {
            header: 'Role',
            cell: (user) => <RoleBadges roles={user.roles} />,
        },
        {
            header: 'Unit',
            cell: (user) => (
                <span className="text-[var(--color-text-secondary)]">
                    {user.units.map((unit) => unit.code).join(', ') || '-'}
                </span>
            ),
        },
        {
            header: 'Status',
            cell: (user) => <UserStatus user={user} />,
        },
        {
            header: 'Login terakhir',
            cell: (user) => (
                <span className="text-xs text-[var(--color-text-muted)]">
                    {user.last_login_at
                        ? formatDateTime(user.last_login_at)
                        : 'Belum pernah'}
                </span>
            ),
        },
        {
            header: '',
            className: 'w-32 text-right',
            cell: (user) => (
                <UserActions
                    user={user}
                    isSelf={user.id === auth.user.id}
                    onEdit={() => openEdit(user)}
                    onAction={setPending}
                />
            ),
        },
    ];

    return (
        <AppLayout>
            <Head title="Pengguna & Role" />

            <PageHeader
                title="Pengguna & Role"
                description="Kelola akun, role, unit kerja, dan bidang teknisi. Akun dinonaktifkan, tidak dihapus."
                actions={
                    <Button variant="primary" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        Tambah Pengguna
                    </Button>
                }
            />

            <div className="mb-5">
                <PillTabs
                    ariaLabel="Menu pengguna"
                    activeKey="users"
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

            <DataTable
                columns={columns}
                paginator={users}
                searchPlaceholder="Cari nama, username, email, NIP…"
                searchValue={filters.q}
                onSearchChange={(value) => setFilter('q', value)}
                filters={
                    <>
                        <FilterSelect
                            label="Filter role"
                            value={filters.role}
                            options={[
                                { value: '', label: 'Semua role' },
                                ...options.roles.map((role) => ({
                                    value: role,
                                    label: ROLE_LABELS[role] ?? role,
                                })),
                            ]}
                            onChange={(value) => setFilter('role', value)}
                        />
                        <FilterSelect
                            label="Filter status"
                            value={filters.status}
                            options={STATUS_FILTER_OPTIONS}
                            onChange={(value) => setFilter('status', value)}
                        />
                    </>
                }
                emptyText="Tidak ada pengguna yang cocok."
                mobileCardRender={(user) => (
                    <Card className="space-y-2 p-4">
                        <div className="flex items-start justify-between gap-2">
                            <div className="min-w-0">
                                <div className="font-medium">{user.name}</div>
                                <div className="truncate text-xs text-[var(--color-text-muted)]">
                                    @{user.username}
                                </div>
                            </div>
                            <UserStatus user={user} />
                        </div>
                        <RoleBadges roles={user.roles} />
                        <div className="flex justify-end">
                            <UserActions
                                user={user}
                                isSelf={user.id === auth.user.id}
                                onEdit={() => openEdit(user)}
                                onAction={setPending}
                            />
                        </div>
                    </Card>
                )}
            />

            <Drawer
                open={drawerOpen}
                onOpenChange={setDrawerOpen}
                title={editing ? 'Ubah Pengguna' : 'Tambah Pengguna'}
                description={
                    editing
                        ? undefined
                        : 'Kata sandi sementara dibuat otomatis dan wajib diganti saat login pertama.'
                }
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
                            form="user-form"
                            loading={form.processing}
                        >
                            Simpan
                        </Button>
                    </>
                }
            >
                <form id="user-form" onSubmit={submit} className="space-y-4">
                    <Field
                        name="name"
                        label="Nama lengkap"
                        required
                        value={form.data.name}
                        error={form.errors.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            name="username"
                            label="Username"
                            required
                            autoComplete="off"
                            value={form.data.username}
                            error={form.errors.username}
                            onChange={(e) =>
                                form.setData('username', e.target.value)
                            }
                        />
                        <Field
                            name="email"
                            label="Email"
                            type="email"
                            required
                            value={form.data.email}
                            error={form.errors.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                        <Field
                            name="nip"
                            label="NIP"
                            inputMode="numeric"
                            value={form.data.nip}
                            error={form.errors.nip}
                            onChange={(e) =>
                                form.setData('nip', e.target.value)
                            }
                        />
                        <Field
                            name="phone"
                            label="Nomor HP"
                            inputMode="tel"
                            value={form.data.phone}
                            error={form.errors.phone}
                            onChange={(e) =>
                                form.setData('phone', e.target.value)
                            }
                        />
                    </div>

                    <CheckboxGroup
                        name="roles"
                        label="Role"
                        required
                        options={options.roles.map((role) => ({
                            value: role,
                            label: ROLE_LABELS[role] ?? role,
                        }))}
                        value={form.data.roles}
                        error={form.errors.roles}
                        onValueChange={(roles) =>
                            form.setData('roles', roles as string[])
                        }
                    />

                    <CheckboxGroup
                        name="unit_ids"
                        label="Unit kerja"
                        required={needsUnit}
                        help="Wajib untuk Penanggung Jawab Unit dan Staf Unit; membatasi data yang terlihat."
                        options={options.units.map((unit) => ({
                            value: unit.id,
                            label: `${unit.code} — ${unit.name}`,
                        }))}
                        columns={1}
                        value={form.data.unit_ids}
                        error={form.errors.unit_ids}
                        onValueChange={(ids) =>
                            form.setData('unit_ids', ids as number[])
                        }
                    />

                    {isTechnician && (
                        <>
                            <SelectField
                                name="technician_field"
                                label="Bidang teknisi"
                                required
                                options={options.technician_fields}
                                value={form.data.technician_field}
                                error={form.errors.technician_field}
                                onValueChange={(value) =>
                                    form.setData('technician_field', value)
                                }
                            />
                            <ToggleField
                                name="is_ticket_coordinator"
                                label="Koordinator tiket"
                                description="Dapat menugaskan tiket kerusakan ke teknisi lain."
                                checked={form.data.is_ticket_coordinator}
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        'is_ticket_coordinator',
                                        checked,
                                    )
                                }
                            />
                        </>
                    )}
                </form>
            </Drawer>

            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && setPending(null)}
                loading={processing}
                variant={
                    pending?.type === 'status' && pending.user.is_active
                        ? 'danger'
                        : 'primary'
                }
                title={
                    pending?.type === 'reset'
                        ? 'Reset kata sandi?'
                        : pending?.user.is_active
                          ? 'Nonaktifkan akun?'
                          : 'Aktifkan akun?'
                }
                description={
                    pending?.type === 'reset'
                        ? `Kata sandi ${pending.user.name} diganti dengan kata sandi sementara baru dan akun dibuka kuncinya. Pengguna wajib menggantinya saat login.`
                        : pending?.user.is_active
                          ? `${pending.user.name} tidak akan bisa login. Riwayat dan data yang terkait tetap tersimpan.`
                          : `${pending?.user.name} akan bisa login kembali.`
                }
                confirmText={
                    pending?.type === 'reset'
                        ? 'Reset kata sandi'
                        : pending?.user.is_active
                          ? 'Nonaktifkan'
                          : 'Aktifkan'
                }
                onConfirm={confirmPending}
            />

            <ConfirmDialog
                open={credential !== null}
                onOpenChange={(open) => !open && setCredential(null)}
                title="Kata sandi sementara"
                description={
                    <TemporaryCredential
                        username={credential?.username ?? ''}
                        password={credential?.password ?? ''}
                    />
                }
                confirmText="Sudah dicatat"
                hideCancel
                onConfirm={() => setCredential(null)}
            />
        </AppLayout>
    );
}

function RoleBadges({ roles }: { roles: string[] }) {
    return (
        <div className="flex flex-wrap gap-1">
            {roles.map((role) => (
                <span
                    key={role}
                    className="inline-flex h-[22px] items-center rounded-full bg-[var(--color-accent-soft)] px-2.5 text-xs font-medium text-[var(--color-accent)]"
                >
                    {ROLE_LABELS[role] ?? role}
                </span>
            ))}
        </div>
    );
}

function UserStatus({ user }: { user: UserRow }) {
    if (!user.is_active) {
        return (
            <StatusBadge value="INACTIVE" label="Nonaktif" variant="neutral" />
        );
    }
    if (user.is_locked) {
        return <StatusBadge value="LOCKED" label="Terkunci" variant="danger" />;
    }
    if (user.must_change_password) {
        return (
            <StatusBadge
                value="PENDING"
                label="Wajib ganti sandi"
                variant="warning"
            />
        );
    }
    return <StatusBadge value="ACTIVE" label="Aktif" variant="success" />;
}

interface UserActionsProps {
    user: UserRow;
    isSelf: boolean;
    onEdit: () => void;
    onAction: (action: PendingAction) => void;
}

function UserActions({ user, isSelf, onEdit, onAction }: UserActionsProps) {
    return (
        <div className="flex justify-end gap-1">
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Ubah ${user.name}`}
                title="Ubah"
                onClick={onEdit}
            >
                <Pencil className="h-4 w-4" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Reset kata sandi ${user.name}`}
                title={
                    user.is_locked
                        ? 'Buka kunci & reset kata sandi'
                        : 'Reset kata sandi'
                }
                onClick={() => onAction({ type: 'reset', user })}
            >
                {user.is_locked ? (
                    <Lock className="h-4 w-4" />
                ) : (
                    <KeyRound className="h-4 w-4" />
                )}
            </Button>
            {!isSelf && (
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={`${user.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${user.name}`}
                    title={user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    onClick={() => onAction({ type: 'status', user })}
                >
                    {user.is_active ? (
                        <UserX className="h-4 w-4" />
                    ) : (
                        <UserCheck className="h-4 w-4" />
                    )}
                </Button>
            )}
        </div>
    );
}

function TemporaryCredential({
    username,
    password,
}: {
    username: string;
    password: string;
}) {
    const copy = () =>
        navigator.clipboard
            .writeText(password)
            .then(() => toast.success('Kata sandi disalin.'));

    return (
        <span className="block space-y-3">
            <span className="block">
                Berikan kata sandi ini kepada <b>@{username}</b> secara
                langsung. Kata sandi hanya ditampilkan sekali dan wajib diganti
                saat login pertama.
            </span>
            <span className="flex items-center justify-between gap-2 rounded-[var(--radius-md)] bg-[var(--color-surface-muted)] px-3 py-2">
                <code className="font-mono text-base font-semibold tracking-wider text-[var(--color-text)]">
                    {password}
                </code>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Salin kata sandi"
                    onClick={copy}
                >
                    <Copy className="h-4 w-4" />
                </Button>
            </span>
        </span>
    );
}
