import { Button } from '@/components/ui/button';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { ReactNode } from 'react';

interface DrawerProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    children: ReactNode;
    footer?: ReactNode;
}

/**
 * Right-side panel for quick forms (design.md §4.12): 480 px on desktop,
 * full screen on mobile.
 */
export function Drawer({
    open,
    onOpenChange,
    title,
    description,
    children,
    footer,
}: DrawerProps) {
    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/40" />
                <DialogPrimitive.Content className="fixed inset-y-0 right-0 z-50 flex w-full flex-col bg-white shadow-pop sm:max-w-[480px] sm:border-l sm:border-[var(--color-border)]">
                    <div className="flex items-start justify-between gap-4 border-b border-[var(--color-border)] px-6 py-5">
                        <div>
                            <DialogPrimitive.Title className="text-lg font-semibold text-[var(--color-text)]">
                                {title}
                            </DialogPrimitive.Title>
                            {description ? (
                                <DialogPrimitive.Description className="mt-1 text-xs text-[var(--color-text-muted)]">
                                    {description}
                                </DialogPrimitive.Description>
                            ) : (
                                <DialogPrimitive.Description className="sr-only">
                                    {title}
                                </DialogPrimitive.Description>
                            )}
                        </div>
                        <DialogPrimitive.Close asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Tutup"
                            >
                                <X className="h-4 w-4" />
                            </Button>
                        </DialogPrimitive.Close>
                    </div>

                    <div className="flex-1 overflow-y-auto px-6 py-5">
                        {children}
                    </div>

                    {footer && (
                        <div className="flex items-center justify-end gap-2 border-t border-[var(--color-border)] px-6 py-4">
                            {footer}
                        </div>
                    )}
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
