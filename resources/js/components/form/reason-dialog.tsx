import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { AlertCircle, X } from 'lucide-react';
import React, { useState } from 'react';

interface ReasonDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    placeholder?: string;
    minLength?: number;
    confirmText?: string;
    variant?: 'danger' | 'primary';
    onConfirm: (reason: string) => void | Promise<void>;
}

export const ReasonDialog: React.FC<ReasonDialogProps> = ({
    open,
    onOpenChange,
    title,
    description = 'Tindakan ini memerlukan alasan tertulis yang akan dicatat di riwayat audit.',
    placeholder = 'Tuliskan alasan lengkap (minimal 10 karakter)...',
    minLength = 10,
    confirmText = 'Kirim & Proses',
    variant = 'danger',
    onConfirm,
}) => {
    const [reason, setReason] = useState('');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const isValid = reason.trim().length >= minLength;

    const handleConfirm = async () => {
        if (!isValid) {
            setError(`Alasan harus minimal ${minLength} karakter.`);
            return;
        }

        setError(null);
        setLoading(true);
        try {
            await onConfirm(reason.trim());
            setReason('');
            onOpenChange(false);
        } catch {
            setError('Gagal memproses tindakan. Silakan coba lagi.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="backdrop-blur-xs animate-in fade-in-0 fixed inset-0 z-50 bg-black/40" />
                <DialogPrimitive.Content className="animate-in fade-in-0 zoom-in-95 fixed left-[50%] top-[50%] z-50 w-full max-w-md translate-x-[-50%] translate-y-[-50%] rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-6 shadow-pop">
                    <div className="flex items-start justify-between">
                        <div className="flex items-center gap-2.5">
                            {variant === 'danger' && (
                                <div className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-danger-soft)] text-[var(--color-danger)]">
                                    <AlertCircle className="h-4 w-4" />
                                </div>
                            )}
                            <DialogPrimitive.Title className="text-base font-semibold text-[var(--color-text)]">
                                {title}
                            </DialogPrimitive.Title>
                        </div>
                        <DialogPrimitive.Close asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="h-7 w-7"
                                aria-label="Tutup"
                            >
                                <X className="h-4 w-4" />
                            </Button>
                        </DialogPrimitive.Close>
                    </div>

                    <DialogPrimitive.Description className="mt-2 text-xs text-[var(--color-text-muted)]">
                        {description}
                    </DialogPrimitive.Description>

                    <div className="mt-4">
                        <textarea
                            value={reason}
                            onChange={(e) => {
                                setReason(e.target.value);
                                if (error) setError(null);
                            }}
                            rows={4}
                            placeholder={placeholder}
                            className="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] p-3 text-sm focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]"
                        />
                        <div className="mt-1 flex items-center justify-between text-xs">
                            <span
                                className={cn(
                                    'tabular-nums',
                                    reason.length < minLength
                                        ? 'text-[var(--color-text-muted)]'
                                        : 'text-[var(--color-success)]',
                                )}
                            >
                                {reason.length}/{minLength} karakter
                            </span>
                            {error && (
                                <span className="text-[var(--color-danger)]">
                                    {error}
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="mt-5 flex items-center justify-end gap-2">
                        <Button
                            variant="secondary"
                            onClick={() => onOpenChange(false)}
                            disabled={loading}
                        >
                            Batal
                        </Button>
                        <Button
                            variant={
                                variant === 'danger' ? 'danger' : 'primary'
                            }
                            onClick={handleConfirm}
                            disabled={!isValid || loading}
                            loading={loading}
                        >
                            {confirmText}
                        </Button>
                    </div>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
};
