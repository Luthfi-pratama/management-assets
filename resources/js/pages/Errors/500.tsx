import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Head, Link } from '@inertiajs/react';
import { AlertOctagon } from 'lucide-react';

interface ErrorProps {
    status?: number;
    message?: string | null;
}

export default function Error500({ message }: ErrorProps) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-[var(--color-surface-muted)] p-4">
            <Head title="Kesalahan Server (500)" />

            <Card className="w-full max-w-md space-y-4 p-8 text-center">
                <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-danger-soft)] text-[var(--color-danger)]">
                    <AlertOctagon className="h-7 w-7" />
                </div>

                <div className="space-y-1">
                    <h1 className="text-xl font-bold text-[var(--color-text)]">
                        Terjadi Kesalahan Server (500)
                    </h1>
                    <p className="text-xs text-[var(--color-text-muted)]">
                        {message ||
                            'Sistem mengalami gangguan saat memproses permintaan Anda. Silakan hubungi tim IT RSUD.'}
                    </p>
                </div>

                <div className="pt-3">
                    <Button variant="primary" asChild>
                        <Link href="/dashboard">Kembali ke Dashboard</Link>
                    </Button>
                </div>
            </Card>
        </div>
    );
}
