import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { LucideIcon } from 'lucide-react';
import React from 'react';

interface EmptyStateProps {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: {
        label: string;
        onClick?: () => void;
        href?: string;
    };
    className?: string;
}

export const EmptyState: React.FC<EmptyStateProps> = ({
    icon: Icon,
    title,
    description,
    action,
    className,
}) => {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center rounded-[var(--radius-lg)] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-surface)] p-8 text-center',
                className,
            )}
        >
            <div className="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-surface-muted)] text-[var(--color-text-muted)]">
                <Icon className="h-7 w-7" />
            </div>
            <h3 className="text-base font-semibold tracking-tight text-[var(--color-text)]">
                {title}
            </h3>
            {description && (
                <p className="mt-1 max-w-sm text-xs text-[var(--color-text-muted)]">
                    {description}
                </p>
            )}
            {action && (
                <div className="mt-4">
                    <Button
                        variant="primary"
                        size="sm"
                        onClick={action.onClick}
                    >
                        {action.label}
                    </Button>
                </div>
            )}
        </div>
    );
};
