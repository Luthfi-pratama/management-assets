import { Card } from '@/components/ui/card';
import { Head } from '@inertiajs/react';
import { ReactNode } from 'react';

interface AuthLayoutProps {
    title: string;
    description?: string;
    footer?: ReactNode;
    children: ReactNode;
}

export function AuthLayout({
    title,
    description,
    footer,
    children,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-[var(--color-surface-muted)] p-4">
            <Head title={title} />

            <div className="w-full max-w-[420px] space-y-6">
                <div className="space-y-2 text-center">
                    <div className="inline-flex h-12 w-12 items-center justify-center rounded-[var(--radius-lg)] bg-[var(--color-brand)] text-lg font-bold text-white">
                        SA
                    </div>
                    <h1 className="text-2xl font-bold tracking-tight text-[var(--color-text)]">
                        SIM-Aset RSUD
                    </h1>
                    <p className="text-xs text-[var(--color-text-muted)]">
                        {description ??
                            'Sistem Informasi Manajemen Aset Terintegrasi'}
                    </p>
                </div>

                <Card className="border border-[var(--color-border)] p-6 md:p-8">
                    {children}
                </Card>

                {footer && (
                    <div className="space-y-1 text-center text-xs text-[var(--color-text-muted)]">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}
