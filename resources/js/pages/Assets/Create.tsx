import {
    AssetForm,
    type AssetFormOptions,
} from '@/components/assets/AssetForm';
import { PageHeader } from '@/components/display/page-header';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface CreateProps {
    formOptions: AssetFormOptions;
}

export default function AssetsCreate({ formOptions }: CreateProps) {
    return (
        <AppLayout>
            <Head title="Tambah Aset" />

            <PageHeader
                title="Tambah Aset Baru"
                description="Aset baru akan tersimpan sebagai Draf hingga divalidasi menjadi Siap Pakai."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('assets.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali</span>
                        </Link>
                    </Button>
                }
            />

            <AssetForm
                mode="create"
                formOptions={formOptions}
                cancelHref={route('assets.index')}
            />
        </AppLayout>
    );
}
