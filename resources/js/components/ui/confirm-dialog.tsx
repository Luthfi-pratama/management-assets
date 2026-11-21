import { Button } from '@/components/ui/button';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { AlertTriangle } from 'lucide-react';
import { ReactNode } from 'react';

interface ConfirmDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    confirmText?: string;
    variant?: 'primary' | 'danger';
    loading?: boolean;
    /** Hide "Batal" for acknowledgement-only dialogs. */
    hideCancel?: boolean;
    onConfirm: () => void;
}

export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmText = 'Ya, lanjutkan',
    variant = 'primary',
    loading = false,
    hideCancel = false,
    onConfirm,
}: ConfirmDialogProps) {
    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/40" />
                <DialogPrimitive.Content className="fixed left-1/2 top-1/2 z-50 w-[calc(100%-2rem)] max-w-[480px] -translate-x-1/2 -translate-y-1/2 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-6 shadow-pop">
                    <div className="flex items-start gap-3">
                        {variant === 'danger' && (
                            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-danger-soft)] text-[var(--color-danger)]">
                                <AlertTriangle className="h-4 w-4" />
                            </div>
                        )}
                        <div>
                            <DialogPrimitive.Title className="text-base font-semibold text-[var(--color-text)]">
                                {title}
                            </DialogPrimitive.Title>
                            <DialogPrimitive.Description className="mt-1.5 text-sm text-[var(--color-text-secondary)]">
                                {description}
                            </DialogPrimitive.Description>
                        </div>
                    </div>
                    <div className="mt-6 flex justify-end gap-2">
                        {!hideCancel && (
                            <DialogPrimitive.Close asChild>
                                <Button variant="secondary">Batal</Button>
                            </DialogPrimitive.Close>
                        )}
                        <Button
                            variant={variant}
                            loading={loading}
                            onClick={onConfirm}
                        >
                            {confirmText}
                        </Button>
                    </div>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
