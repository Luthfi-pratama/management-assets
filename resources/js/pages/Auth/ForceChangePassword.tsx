import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Head, useForm } from '@inertiajs/react';
import { Lock, ShieldAlert } from 'lucide-react';
import React from 'react';

export default function ForceChangePassword() {
    const { data, setData, post, processing, errors } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/force-change-password');
    };

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-[var(--color-surface-muted)] p-4">
            <Head title="Wajib Ganti Kata Sandi" />

            <div className="w-full max-w-[420px] space-y-6">
                <div className="space-y-2 text-center">
                    <div className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--color-warning)] text-lg font-bold text-white shadow-sm">
                        <ShieldAlert className="h-6 w-6" />
                    </div>
                    <h1 className="text-xl font-bold tracking-tight text-[var(--color-text)]">
                        Wajib Perbarui Kata Sandi
                    </h1>
                    <p className="mx-auto max-w-xs text-xs text-[var(--color-text-muted)]">
                        Untuk keamanan akun, Anda diwajibkan mengganti kata
                        sandi sementara sebelum melanjutkan.
                    </p>
                </div>

                <Card className="shadow-xs border border-[var(--color-border)] p-6 md:p-8">
                    <form onSubmit={submit} className="space-y-4">
                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]">
                                Kata Sandi Saat Ini{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={data.current_password}
                                    onChange={(e) =>
                                        setData(
                                            'current_password',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Masukkan kata sandi saat ini"
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {errors.current_password && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {errors.current_password}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]">
                                Kata Sandi Baru{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={data.password}
                                    onChange={(e) =>
                                        setData('password', e.target.value)
                                    }
                                    placeholder="Minimal 8 karakter huruf + angka"
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {errors.password && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {errors.password}
                                </p>
                            )}
                            <p className="text-[11px] text-[var(--color-text-muted)]">
                                Kebijakan: minimal 8 karakter, kombinasi huruf
                                dan angka.
                            </p>
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]">
                                Konfirmasi Kata Sandi Baru{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    type="password"
                                    value={data.password_confirmation}
                                    onChange={(e) =>
                                        setData(
                                            'password_confirmation',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Ulangi kata sandi baru"
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                        </div>

                        <div className="pt-2">
                            <Button
                                type="submit"
                                variant="primary"
                                className="shadow-xs h-11 w-full text-base font-semibold"
                                loading={processing}
                            >
                                Simpan & Lanjutkan ke Dashboard
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>
        </div>
    );
}
