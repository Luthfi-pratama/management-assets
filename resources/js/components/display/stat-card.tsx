import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ChevronRight, LucideIcon } from 'lucide-react';
import React from 'react';

interface StatCardProps {
    icon?: LucideIcon;
    label: string;
    value: string | number;
    caption?: string;
    trend?: {
        value: string;
        positive?: boolean;
    };
    href?: string;
    className?: string;
    secondaryValue?: string | number;
    secondaryLabel?: string;
}

export const StatCard: React.FC<StatCardProps> = ({
    icon: Icon,
    label,
    value,
    caption,
    trend,
    href,
    className,
    secondaryValue,
    secondaryLabel,
}) => {
    const cardContent = (
        <Card
            className={cn('relative overflow-hidden transition-all', className)}
        >
            <div className="flex items-start justify-between">
                <div className="flex items-center gap-2 text-sm font-medium text-[var(--color-text-secondary)]">
                    {Icon && (
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--color-surface-muted)] text-[var(--color-text)]">
                            <Icon className="h-4 w-4" />
                        </div>
                    )}
                    <span>{label}</span>
                </div>
                {href && (
                    <Button
                        variant="icon"
                        size="icon"
                        className="h-7 w-7"
                        aria-label={`Detail ${label}`}
                    >
                        <ChevronRight className="h-4 w-4" />
                    </Button>
                )}
            </div>

            <div className="mt-3 flex items-baseline justify-between">
                <div>
                    <div className="text-3xl font-semibold tabular-nums tracking-tight text-[var(--color-text)]">
                        {value}
                    </div>
                    {caption && (
                        <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                            {caption}
                        </p>
                    )}
                </div>

                {trend && (
                    <span
                        className={cn(
                            'inline-flex items-center gap-0.5 rounded-md px-2 py-0.5 text-xs font-semibold',
                            trend.positive !== false
                                ? 'bg-[var(--color-success-soft)] text-[var(--color-success)]'
                                : 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]',
                        )}
                    >
                        {trend.positive !== false ? '↑' : '↓'} {trend.value}
                    </span>
                )}
            </div>

            {secondaryValue !== undefined && secondaryLabel && (
                <div className="mt-3 flex items-center justify-between border-t border-[var(--color-border)] pt-3 text-xs text-[var(--color-text-muted)]">
                    <span>{secondaryLabel}</span>
                    <span className="font-semibold tabular-nums text-[var(--color-text)]">
                        {secondaryValue}
                    </span>
                </div>
            )}
        </Card>
    );

    if (href) {
        return (
            <Link href={href} className="group block">
                {cardContent}
            </Link>
        );
    }

    return cardContent;
};
