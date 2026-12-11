import { getStatusMeta, StatusVariant } from '@/lib/status';
import { cn } from '@/lib/utils';
import React from 'react';

const VARIANT_STYLES: Record<
    StatusVariant,
    { bg: string; text: string; dot: string }
> = {
    success: {
        bg: 'bg-[var(--color-success-soft)]',
        text: 'text-[var(--color-success)]',
        dot: 'bg-[var(--color-success)]',
    },
    warning: {
        bg: 'bg-[var(--color-warning-soft)]',
        text: 'text-[var(--color-warning)]',
        dot: 'bg-[var(--color-warning)]',
    },
    danger: {
        bg: 'bg-[var(--color-danger-soft)]',
        text: 'text-[var(--color-danger)]',
        dot: 'bg-[var(--color-danger)]',
    },
    info: {
        bg: 'bg-[var(--color-info-soft)]',
        text: 'text-[var(--color-info)]',
        dot: 'bg-[var(--color-info)]',
    },
    neutral: {
        bg: 'bg-[var(--color-neutral-soft)]',
        text: 'text-[var(--color-neutral)]',
        dot: 'bg-[var(--color-neutral)]',
    },
};

interface StatusBadgeProps {
    type?:
        | 'asset'
        | 'condition'
        | 'urgency'
        | 'ticket'
        | 'compliance'
        | 'receipt'
        | 'function_test'
        | 'maintenance_result'
        | 'mutation'
        | 'loan'
        | 'disposal'
        | 'opname_status'
        | 'opname_result';
    value: string | null | undefined;
    label?: string;
    variant?: StatusVariant;
    className?: string;
}

export const StatusBadge: React.FC<StatusBadgeProps> = ({
    type = 'asset',
    value,
    label: customLabel,
    variant: customVariant,
    className,
}) => {
    const meta = getStatusMeta(type, value);
    const finalLabel = customLabel || meta.label;
    const finalVariant = customVariant || meta.variant;
    const styles = VARIANT_STYLES[finalVariant] || VARIANT_STYLES.neutral;

    return (
        <span
            className={cn(
                'inline-flex h-[22px] items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-xs font-medium',
                styles.bg,
                styles.text,
                className,
            )}
        >
            <span
                className={cn(
                    'h-1.5 w-1.5 rounded-full',
                    styles.dot,
                    type === 'urgency' && value === 'KRITIS' && 'animate-pulse',
                )}
            />
            <span>{finalLabel}</span>
        </span>
    );
};
