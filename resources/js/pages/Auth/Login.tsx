import { Field } from '@/components/form/field';
import { Button } from '@/components/ui/button';
import { AuthLayout } from '@/layouts/auth-layout';
import { Link, useForm } from '@inertiajs/react';
import { AlertCircle, Lock, User } from 'lucide-react';
import { FormEvent } from 'react';

interface LoginProps {
    status?: string | null;
    canResetPassword?: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        login: '',
        password: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout
            title="Masuk ke Sistem"
            footer={
                <>
                    <p>Akses terbatas hanya untuk pegawai & staf RSUD resmi.</p>
                    <p>
                        Akun terkunci sementara setelah beberapa kali gagal
                        masuk berturut-turut.
                    </p>
                </>
            }
        >
            {status && (
                <div className="mb-4 rounded-[var(--radius-md)] bg-[var(--color-success-soft)] p-3 text-xs font-medium text-[var(--color-success)]">
                    {status}
                </div>
            )}

            {errors.login && (
                <div
                    role="alert"
                    className="mb-4 flex items-start gap-2 rounded-[var(--radius-md)] bg-[var(--color-danger-soft)] p-3 text-xs text-[var(--color-danger)]"
                >
                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{errors.login}</span>
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <Field
                    label="Username atau Email"
                    name="login"
                    icon={User}
                    value={data.login}
                    onChange={(e) => setData('login', e.target.value)}
                    placeholder="nama_pengguna atau email@rsud.go.id"
                    autoComplete="username"
                    required
                    autoFocus
                />

                <Field
                    label="Kata Sandi"
                    name="password"
                    type="password"
                    icon={Lock}
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    placeholder="Masukkan kata sandi"
                    autoComplete="current-password"
                    error={errors.password}
                    required
                />

                {canResetPassword && (
                    <div className="text-right text-xs">
                        <Link
                            href={route('password.request')}
                            className="font-medium text-[var(--color-accent)] hover:underline"
                        >
                            Lupa kata sandi?
                        </Link>
                    </div>
                )}

                <Button
                    type="submit"
                    variant="primary"
                    size="lg"
                    className="w-full"
                    loading={processing}
                >
                    Masuk ke SIM-Aset
                </Button>
            </form>
        </AuthLayout>
    );
}
