import { cn } from '@/lib/utils';
import React from 'react';

interface TrendBadgeProps {
    value: number | string;
    positive?: boolean;
    className?: string;
}

export const TrendBadge: React.FC<TrendBadgeProps> = ({
    value,
    positive = true,
    className,
}) => {
    const displayValue =
        typeof value === 'number' ? `${Math.abs(value)}%` : value;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-0.5 rounded-md px-2 py-0.5 text-xs font-semibold tabular-nums',
                positive
                    ? 'bg-[var(--color-success-soft)] text-[var(--color-success)]'
                    : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]',
                className,
            )}
        >
            <span>{positive ? '↑' : '↓'}</span>
            <span>{displayValue}</span>
        </span>
    );
};
