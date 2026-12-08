import { PageHeader } from '@/components/display/page-header';
import {
    ReceiptForm,
    type ReceiptFormOptions,
    type ReceiptInitialData,
} from '@/components/receipts/ReceiptForm';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface EditProps {
    receipt: ReceiptInitialData & { id: number; number: string };
    formOptions: ReceiptFormOptions;
}

export default function ReceiptsEdit({ receipt, formOptions }: EditProps) {
    return (
        <AppLayout>
            <Head title={`Ubah ${receipt.number}`} />

            <PageHeader
                title={`Ubah Penerimaan: ${receipt.number}`}
                description={`BAST: ${receipt.bast_number}`}
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('receipts.show', receipt.id)}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali ke Detail</span>
                        </Link>
                    </Button>
                }
            />

            <ReceiptForm
                mode="edit"
                initialData={receipt}
                formOptions={formOptions}
                cancelHref={route('receipts.show', receipt.id)}
            />
        </AppLayout>
    );
}
