import { PageHeader } from '@/components/display/page-header';
import { Field } from '@/components/form/field';
import { FormSection } from '@/components/form/form-section';
import {
    SelectField,
    TextareaField,
    inputClass,
} from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { FormEvent } from 'react';

interface AssetOption {
    id: number;
    inventory_code: string;
    name: string;
    unit_name: string | null;
    room_name: string | null;
}

interface CreateProps {
    assets: AssetOption[];
    borrowerRooms: Array<{ value: string; label: string }>;
}

export default function LoansCreate({ assets, borrowerRooms }: CreateProps) {
    const today = new Date().toISOString().slice(0, 10);

    const { data, setData, post, processing, errors } = useForm({
        asset_id: '',
        borrower_room_id: '',
        starts_on: today,
        due_on: '',
        reason: '',
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post(route('loans.store'));
    };

    return (
        <AppLayout>
            <Head title="Ajukan Peminjaman Aset" />

            <PageHeader
                title="Ajukan Peminjaman Aset"
                description="Pinjam aset Siap Pakai dari unit lain untuk kebutuhan sementara."
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('loans.index')}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Daftar Peminjaman</span>
                        </Link>
                    </Button>
                }
            />

            <form
                onSubmit={handleSubmit}
                className="mx-auto max-w-3xl space-y-4 pb-16"
            >
                <FormSection title="Detail Peminjaman">
                    <SelectField
                        name="asset_id"
                        label="Aset yang Dipinjam"
                        required
                        value={data.asset_id}
                        onValueChange={(v) => setData('asset_id', v)}
                        error={errors.asset_id}
                        options={assets.map((a) => ({
                            value: String(a.id),
                            label: `${a.inventory_code} — ${a.name} (Milik ${a.unit_name || '-'})`,
                        }))}
                    />

                    <SelectField
                        name="borrower_room_id"
                        label="Ruangan Penempatan Sementara"
                        required
                        value={data.borrower_room_id}
                        onValueChange={(v) => setData('borrower_room_id', v)}
                        error={errors.borrower_room_id}
                        options={borrowerRooms}
                    />

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field
                            label="Tanggal Mulai Pinjam"
                            required
                            error={errors.starts_on}
                        >
                            <input
                                type="date"
                                className={inputClass(
                                    Boolean(errors.starts_on),
                                )}
                                value={data.starts_on}
                                onChange={(e) =>
                                    setData('starts_on', e.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Tanggal Rencana Kembali"
                            required
                            error={errors.due_on}
                        >
                            <input
                                type="date"
                                className={inputClass(Boolean(errors.due_on))}
                                value={data.due_on}
                                onChange={(e) =>
                                    setData('due_on', e.target.value)
                                }
                            />
                        </Field>
                    </div>

                    <TextareaField
                        name="reason"
                        label="Keperluan Peminjaman"
                        required
                        rows={3}
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        error={errors.reason}
                        placeholder="Jelaskan keperluan peminjaman (minimal 10 karakter)..."
                    />
                </FormSection>

                <div className="flex justify-end gap-3">
                    <Button variant="secondary" type="button" asChild>
                        <Link href={route('loans.index')}>Batal</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Mengirim...' : 'Ajukan Peminjaman'}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
