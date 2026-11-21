import { Field } from '@/components/form/field';
import { Button } from '@/components/ui/button';
import { AuthLayout } from '@/layouts/auth-layout';
import { useForm } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import { FormEvent } from 'react';

interface ResetPasswordProps {
    token: string;
    email: string;
}

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout
            title="Atur Ulang Kata Sandi"
            description="Buat kata sandi baru: minimal 8 karakter, kombinasi huruf dan angka."
        >
            <form onSubmit={submit} className="space-y-4">
                <Field
                    label="Email"
                    name="email"
                    type="email"
                    icon={Mail}
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    autoComplete="username"
                    error={errors.email}
                    required
                />
                <Field
                    label="Kata Sandi Baru"
                    name="password"
                    type="password"
                    icon={Lock}
                    value={data.password}
                    onChange={(e) => setData('password', e.target.value)}
                    autoComplete="new-password"
                    error={errors.password}
                    required
                    autoFocus
                />
                <Field
                    label="Konfirmasi Kata Sandi Baru"
                    name="password_confirmation"
                    type="password"
                    icon={Lock}
                    value={data.password_confirmation}
                    onChange={(e) =>
                        setData('password_confirmation', e.target.value)
                    }
                    autoComplete="new-password"
                    error={errors.password_confirmation}
                    required
                />
                <Button
                    type="submit"
                    variant="primary"
                    size="lg"
                    className="w-full"
                    loading={processing}
                >
                    Simpan Kata Sandi Baru
                </Button>
            </form>
        </AuthLayout>
    );
}
