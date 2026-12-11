import { PageHeader } from '@/components/display/page-header';
import { SelectField, inputClass } from '@/components/form/inputs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, QrCode } from 'lucide-react';
import { FormEvent } from 'react';

interface ScanProps {
    opname: {
        id: number;
        number: string;
        name: string;
        status: string;
        total_count: number;
        checked_count: number;
    };
    rooms: Array<{ value: string; label: string }>;
    conditions: Array<{ value: string; label: string }>;
}

export default function StockOpnamesScan({
    opname,
    rooms,
    conditions,
}: ScanProps) {
    const checkForm = useForm({
        code: '',
        found_room_id: rooms[0]?.value || '',
        condition_found: 'BAIK',
        label_ok: true,
    });

    const findingForm = useForm({
        room_id: rooms[0]?.value || '',
        description: '',
    });

    const handleCheck = (e: FormEvent) => {
        e.preventDefault();
        checkForm.post(route('stock-opnames.check', opname.id), {
            preserveScroll: true,
            onSuccess: () => checkForm.setData('code', ''),
        });
    };

    const handleFinding = (e: FormEvent) => {
        e.preventDefault();
        findingForm.post(route('stock-opnames.findings.store', opname.id), {
            preserveScroll: true,
            onSuccess: () => findingForm.setData('description', ''),
        });
    };

    return (
        <AppLayout>
            <Head title={`Mode Pindai — ${opname.number}`} />

            <PageHeader
                title="Mode Pindai Stock Opname"
                description={`${opname.number} • Progres: ${opname.checked_count} / ${opname.total_count} aset`}
                actions={
                    <Button variant="secondary" asChild>
                        <Link href={route('stock-opnames.show', opname.id)}>
                            <ArrowLeft className="h-4 w-4" />
                            <span>Detail Sesi</span>
                        </Link>
                    </Button>
                }
            />

            <div className="mx-auto max-w-xl space-y-4 pb-16">
                <Card className="p-4">
                    <form onSubmit={handleCheck} className="space-y-3">
                        <SelectField
                            name="found_room_id"
                            label="Ruangan Tempat Pemindaian"
                            required
                            value={checkForm.data.found_room_id}
                            onValueChange={(v) =>
                                checkForm.setData('found_room_id', v)
                            }
                            error={checkForm.errors.found_room_id}
                            options={rooms}
                        />

                        <div className="space-y-1.5">
                            <label className="block text-sm font-medium text-[var(--color-text)]">
                                Kode Inventaris / URL QR
                            </label>
                            <div className="flex gap-2">
                                <input
                                    type="text"
                                    autoFocus
                                    className={inputClass(
                                        Boolean(checkForm.errors.code),
                                    )}
                                    value={checkForm.data.code}
                                    onChange={(e) =>
                                        checkForm.setData(
                                            'code',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Pindai atau ketik MED-2026-00001"
                                />
                            </div>
                            {checkForm.errors.code && (
                                <p className="text-xs text-[var(--color-danger)]">
                                    {checkForm.errors.code}
                                </p>
                            )}
                        </div>

                        <SelectField
                            name="condition_found"
                            label="Kondisi Fisik Saat Dicek"
                            required
                            value={checkForm.data.condition_found}
                            onValueChange={(v) =>
                                checkForm.setData('condition_found', v)
                            }
                            options={conditions}
                        />

                        <label className="flex cursor-pointer items-center gap-2 rounded-[12px] border border-[var(--color-border)] p-3 text-sm">
                            <input
                                type="checkbox"
                                checked={checkForm.data.label_ok}
                                onChange={(e) =>
                                    checkForm.setData(
                                        'label_ok',
                                        e.target.checked,
                                    )
                                }
                            />
                            <span>Label QR terbaca baik & tidak rusak</span>
                        </label>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={checkForm.processing}
                        >
                            <CheckCircle2 className="h-4 w-4" />
                            <span>Catat Pengecekan Aset</span>
                        </Button>
                    </form>
                </Card>

                <Card className="p-4">
                    <div className="mb-3 flex items-center gap-2 text-sm font-semibold text-[var(--color-text)]">
                        <QrCode className="h-4 w-4 text-[var(--color-primary)]" />
                        <span>Catat Temuan Barang Tanpa Label</span>
                    </div>
                    <form onSubmit={handleFinding} className="space-y-3">
                        <SelectField
                            name="finding_room_id"
                            label="Ruangan Temuan"
                            required
                            value={findingForm.data.room_id}
                            onValueChange={(v) =>
                                findingForm.setData('room_id', v)
                            }
                            options={rooms}
                        />
                        <textarea
                            rows={2}
                            className={inputClass(
                                Boolean(findingForm.errors.description),
                            )}
                            value={findingForm.data.description}
                            onChange={(e) =>
                                findingForm.setData(
                                    'description',
                                    e.target.value,
                                )
                            }
                            placeholder="Deskripsi barang yang tidak terdaftar / tanpa label..."
                        />
                        <Button
                            type="submit"
                            variant="secondary"
                            className="w-full"
                            disabled={findingForm.processing}
                        >
                            Simpan Temuan
                        </Button>
                    </form>
                </Card>
            </div>
        </AppLayout>
    );
}
