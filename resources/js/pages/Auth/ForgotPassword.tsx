import { Field } from '@/components/form/field';
import { Button } from '@/components/ui/button';
import { AuthLayout } from '@/layouts/auth-layout';
import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Mail } from 'lucide-react';
import { FormEvent } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <AuthLayout
            title="Lupa Kata Sandi"
            description="Masukkan email resmi Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi."
        >
            {status && (
                <div className="mb-4 rounded-[var(--radius-md)] bg-[var(--color-success-soft)] p-3 text-xs font-medium text-[var(--color-success)]">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <Field
                    label="Email"
                    name="email"
                    type="email"
                    icon={Mail}
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    autoComplete="email"
                    error={errors.email}
                    required
                    autoFocus
                />
                <Button
                    type="submit"
                    variant="primary"
                    size="lg"
                    className="w-full"
                    loading={processing}
                >
                    Kirim Tautan Atur Ulang
                </Button>
                <Link
                    href={route('login')}
                    className="flex items-center justify-center gap-1.5 text-xs font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-text)]"
                >
                    <ArrowLeft className="h-3.5 w-3.5" />
                    Kembali ke halaman masuk
                </Link>
            </form>
        </AuthLayout>
    );
}
