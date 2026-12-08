import { PageHeader } from '@/components/display/page-header';
import {
    ReceiptForm,
    type ReceiptFormOptions,
} from '@/components/receipts/ReceiptForm';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface CreateProps {
    formOptions: ReceiptFormOptions;
}

export default function ReceiptsCreate({ formOptions }: CreateProps) {
    return (
        <AppLayout>
            <Head title="Buat Penerimaan Aset" />

            <PageHeader
                title="Buat Penerimaan Aset Baru"
                description="Catat BAST pengadaan/hibah beserta daftar aset untuk proses uji fungsi dan konfirmasi unit."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('receipts.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                }
            />

            <ReceiptForm
                mode="create"
                formOptions={formOptions}
                cancelHref={route('receipts.index')}
            />
        </AppLayout>
    );
}
