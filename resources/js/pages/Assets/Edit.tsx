import {
    AssetForm,
    type AssetFormInitialData,
    type AssetFormOptions,
} from '@/components/assets/AssetForm';
import { PageHeader } from '@/components/display/page-header';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface EditProps {
    asset: AssetFormInitialData & { id: number };
    formOptions: AssetFormOptions;
}

export default function AssetsEdit({ asset, formOptions }: EditProps) {
    return (
        <AppLayout>
            <Head title={`Ubah ${asset.inventory_code}`} />

            <PageHeader
                title={`Ubah Aset: ${asset.inventory_code}`}
                description={asset.name}
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('assets.show', asset.id)}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali ke Detail</span>
                        </Link>
                    </Button>
                }
            />

            <AssetForm
                mode="edit"
                initialData={asset}
                formOptions={formOptions}
                cancelHref={route('assets.show', asset.id)}
            />
        </AppLayout>
    );
}
