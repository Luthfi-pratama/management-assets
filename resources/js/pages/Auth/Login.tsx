import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Head, useForm } from '@inertiajs/react';
import { AlertCircle, Lock, User } from 'lucide-react';
import React from 'react';

interface LoginProps {
    status?: string | null;
}

export default function Login({ status }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/login', {
            onFinish: () => reset('password'),
        });
    };

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-[var(--color-surface-muted)] p-4">
            <Head title="Masuk ke Sistem" />

            <div className="w-full max-w-[420px] space-y-6">
                {/* Brand Logo & Header */}
                <div className="space-y-2 text-center">
                    <div className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--color-brand)] text-lg font-bold text-white shadow-sm">
                        SA
                    </div>
                    <h1 className="text-2xl font-bold tracking-tight text-[var(--color-text)]">
                        SIM-Aset RSUD
                    </h1>
                    <p className="text-xs text-[var(--color-text-muted)]">
                        Sistem Informasi Manajemen Aset Terintegrasi
                    </p>
                </div>

                <Card className="shadow-xs border border-[var(--color-border)] p-6 md:p-8">
                    {status && (
                        <div className="mb-4 flex items-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-success-soft)] p-3 text-xs font-medium text-[var(--color-success)]">
                            <span>{status}</span>
                        </div>
                    )}

                    {errors.login && (
                        <div className="mb-4 flex items-start gap-2 rounded-[var(--radius-md)] bg-[var(--color-danger-soft)] p-3 text-xs text-[var(--color-danger)]">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                            <span>{errors.login}</span>
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-4">
                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]">
                                Username atau Email{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <User className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    id="login"
                                    type="text"
                                    name="login"
                                    value={data.login}
                                    onChange={(e) =>
                                        setData('login', e.target.value)
                                    }
                                    placeholder="nama_pengguna atau email@rsud.go.id"
                                    required
                                    autoFocus
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] transition-all focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <label className="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]">
                                Kata Sandi{' '}
                                <span className="text-[var(--color-danger)]">
                                    *
                                </span>
                            </label>
                            <div className="relative">
                                <Lock className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    value={data.password}
                                    onChange={(e) =>
                                        setData('password', e.target.value)
                                    }
                                    placeholder="Masukkan kata sandi"
                                    required
                                    className="h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white pl-10 pr-3 text-sm text-[var(--color-text)] transition-all focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                                />
                            </div>
                            {errors.password && (
                                <p className="mt-1 text-xs text-[var(--color-danger)]">
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        <div className="flex items-center justify-between pt-1 text-xs">
                            <label className="flex cursor-pointer select-none items-center gap-2 text-[var(--color-text-secondary)]">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    checked={data.remember}
                                    onChange={(e) =>
                                        setData('remember', e.target.checked)
                                    }
                                    className="rounded border-[var(--color-border)] text-[var(--color-primary)] focus:ring-[var(--color-primary-soft)]"
                                />
                                <span>Ingat saya</span>
                            </label>
                        </div>

                        <div className="pt-2">
                            <Button
                                type="submit"
                                variant="primary"
                                className="shadow-xs h-11 w-full text-base font-semibold"
                                loading={processing}
                            >
                                Masuk ke SIM-Aset
                            </Button>
                        </div>
                    </form>
                </Card>

                {/* Footer security note */}
                <div className="space-y-1 text-center text-xs text-[var(--color-text-muted)]">
                    <p>Akses terbatas hanya untuk pegawai & staf RSUD resmi.</p>
                    <p>
                        Akun terkunci otomatis setelah 5 kali gagal
                        berturut-turut.
                    </p>
                </div>
            </div>
        </div>
    );
}
