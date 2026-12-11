import { PageHeader } from '@/components/display/page-header';
import { FormSection } from '@/components/form/form-section';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { PageProps } from '@/types/models';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Lock, Mail, Shield, User as UserIcon } from 'lucide-react';
import React from 'react';
import { toast } from 'sonner';

export default function ProfileEdit({
    status,
    notificationTypes = [],
    notificationPreferences = {},
}: {
    status?: string;
    notificationTypes?: Array<{ value: string; label: string }>;
    notificationPreferences?: Record<string, { email?: boolean }>;
}) {
    const { auth } = usePage<PageProps>().props;
    const user = auth.user;

    // Profile update form
    const profileForm = useForm({
        name: user?.name || '',
        email: user?.email || '',
    });

    const updateProfile = (e: React.FormEvent) => {
        e.preventDefault();
        profileForm.patch('/profile', {
            onSuccess: () => toast.success('Profil berhasil diperbarui.'),
        });
    };

    const prefForm = useForm<{
        preferences: Record<string, { email: boolean }>;
    }>({
        preferences: Object.fromEntries(
            notificationTypes.map((t) => [
                t.value,
                { email: Boolean(notificationPreferences[t.value]?.email) },
            ]),
        ),
    });

    const updatePreferences = (e: React.FormEvent) => {
        e.preventDefault();
        prefForm.patch('/profile/notifications', {
            preserveScroll: true,
            onSuccess: () =>
                toast.success('Preferensi notifikasi berhasil disimpan.'),
        });
    };

    // Password update form
    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = (e: React.FormEvent) => {
        e.preventDefault();
        passwordForm.put('/password', {
            onSuccess: () => {
                passwordForm.reset();
                toast.success('Kata sandi berhasil diubah.');
            },
        });
    };

    return (
        <AppLayout>
            <Head title="Profil Akun" />

            <PageHeader
                title="Profil Pengguna"
                description="Kelola informasi akun, email resmi, dan keamanan kata sandi Anda."
            />

            {status && (
                <div className="mb-4 rounded-[var(--radius-md)] bg-[var(--color-success-soft)] p-3 text-xs font-medium text-[var(--color-success)]">
                    {status}
                </div>
            )}

            <div className="max-w-3xl space-y-6">
                {/* Account Details & Role */}
                <FormSection
                    title="Informasi Pegawai"
                    description="Identitas dan hak akses akun Anda pada sistem SIM-Aset RSUD."
                >
                    <div className="grid grid-cols-1 gap-4 pb-2 sm:grid-cols-2">
                        <div>
                            <span className="text-xs font-medium text-[var(--color-text-muted)]">
                                Username:
                            </span>
                            <div className="mt-0.5 font-mono text-sm font-semibold text-[var(--color-text)]">
                                @{user?.username}
                            </div>
                        </div>

                        <div>
                            <span className="text-xs font-medium text-[var(--color-text-muted)]">
                                NIP:
                            </span>
                            <div className="mt-0.5 text-sm font-semibold tabular-nums text-[var(--color-text)]">
                                {user?.nip || '-'}
                            </div>
                        </div>

                        <div>
                            <span className="text-xs font-medium text-[var(--color-text-muted)]">
                                Role Pengguna:
                            </span>
                            <div className="mt-1 flex flex-wrap gap-1">
                                {user?.roles?.map((r, i) => (
                                    <span
                                        key={i}
                                        className="inline-flex items-center gap-1 rounded-full bg-[var(--color-accent-soft)] px-2.5 py-0.5 text-xs font-semibold text-[var(--color-accent)]"
                                    >
                                        <Shield className="h-3 w-3" />
                                        {r}
                                    </span>
                                ))}
                            </div>
                        </div>

                        {user?.technician_field && (
                            <div>
                                <span className="text-xs font-medium text-[var(--color-text-muted)]">
                                    Bidang Teknisi:
                                </span>
                                <div className="mt-0.5 text-sm font-semibold text-[var(--color-text)]">
                                    {user.technician_field}
                                </div>
                            </div>
                        )}
                    </div>
                </FormSection>

                {/* Update Name & Email Form */}
                <FormSection
                    title="Ubah Nama & Surel"
                    description="Pastikan surel yang dimasukkan adalah alamat aktif untuk notifikasi sistem."
                >
                    <form onSubmit={updateProfile} className="space-y-4">
                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase text-[var(--color-text-secondary)]">
                                Nama Lengkap{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <UserIcon className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="text"
                                    value={profileForm.data.name}
                                    onChange={(e) =>
                                        profileForm.setData(
                                            'name',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {profileForm.errors.name && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {profileForm.errors.name}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase text-[var(--color-text-secondary)]">
                                Alamat Surel (Email){' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Mail className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="email"
                                    value={profileForm.data.email}
                                    onChange={(e) =>
                                        profileForm.setData(
                                            'email',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {profileForm.errors.email && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {profileForm.errors.email}
                                </p>
                            )}
                        </div>

                        <div className="flex justify-end pt-2">
                            <Button
                                type="submit"
                                variant="primary"
                                loading={profileForm.processing}
                            >
                                Simpan Perubahan Profil
                            </Button>
                        </div>
                    </form>
                </FormSection>

                {/* Update Password Form */}
                <FormSection
                    title="Perbarui Kata Sandi"
                    description="Gunakan minimal 8 karakter dengan kombinasi huruf dan angka demi keamanan."
                >
                    <form onSubmit={updatePassword} className="space-y-4">
                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase text-[var(--color-text-secondary)]">
                                Kata Sandi Saat Ini{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={passwordForm.data.current_password}
                                    onChange={(e) =>
                                        passwordForm.setData(
                                            'current_password',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {passwordForm.errors.current_password && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {passwordForm.errors.current_password}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase text-[var(--color-text-secondary)]">
                                Kata Sandi Baru{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={passwordForm.data.password}
                                    onChange={(e) =>
                                        passwordForm.setData(
                                            'password',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {passwordForm.errors.password && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {passwordForm.errors.password}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase text-[var(--color-text-secondary)]">
                                Konfirmasi Kata Sandi Baru{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={
                                        passwordForm.data.password_confirmation
                                    }
                                    onChange={(e) =>
                                        passwordForm.setData(
                                            'password_confirmation',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                        </div>

                        <div className="flex justify-end pt-2">
                            <Button
                                type="submit"
                                variant="secondary"
                                loading={passwordForm.processing}
                            >
                                Ubah Kata Sandi
                            </Button>
                        </div>
                    </form>
                </FormSection>

                {notificationTypes.length > 0 && (
                    <FormSection
                        title="Preferensi Notifikasi Email"
                        description="Notifikasi dalam aplikasi selalu aktif. Pilih jenis pemberitahuan yang juga ingin dikirim ke email Anda."
                    >
                        <form
                            onSubmit={updatePreferences}
                            className="space-y-3"
                        >
                            <div className="space-y-2">
                                {notificationTypes.map((t) => (
                                    <label
                                        key={t.value}
                                        className="flex cursor-pointer items-center justify-between rounded-[12px] border border-[var(--color-border)] px-3.5 py-2.5 text-sm hover:bg-[var(--color-surface-muted)]"
                                    >
                                        <span className="text-[var(--color-text)]">
                                            {t.label}
                                        </span>
                                        <input
                                            type="checkbox"
                                            checked={Boolean(
                                                prefForm.data.preferences[
                                                    t.value
                                                ]?.email,
                                            )}
                                            onChange={(e) =>
                                                prefForm.setData(
                                                    'preferences',
                                                    {
                                                        ...prefForm.data
                                                            .preferences,
                                                        [t.value]: {
                                                            email: e.target
                                                                .checked,
                                                        },
                                                    },
                                                )
                                            }
                                        />
                                    </label>
                                ))}
                            </div>
                            <div className="flex justify-end pt-2">
                                <Button
                                    type="submit"
                                    variant="secondary"
                                    loading={prefForm.processing}
                                >
                                    Simpan Preferensi
                                </Button>
                            </div>
                        </form>
                    </FormSection>
                )}
            </div>
        </AppLayout>
    );
}
