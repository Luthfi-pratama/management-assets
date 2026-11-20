import { cn } from '@/lib/utils';
import React from 'react';

export interface TimelineItem {
    title: string;
    at: string;
    by?: string | null;
    variant?: 'success' | 'warning' | 'danger' | 'info' | 'neutral';
    description?: string | null;
}

interface TimelineProps {
    items: TimelineItem[];
    className?: string;
}

const DOT_COLORS = {
    success: 'bg-[var(--color-success)]',
    warning: 'bg-[var(--color-warning)]',
    danger: 'bg-[var(--color-danger)]',
    info: 'bg-[var(--color-info)]',
    neutral: 'bg-[var(--color-neutral)]',
};

export const Timeline: React.FC<TimelineProps> = ({ items, className }) => {
    if (!items || items.length === 0) {
        return (
            <div className="py-4 text-center text-sm text-[var(--color-text-muted)]">
                Belum ada riwayat aktivitas.
            </div>
        );
    }

    return (
        <div
            className={cn(
                'relative space-y-6 pl-6 before:absolute before:bottom-2 before:left-2 before:top-2 before:w-[2px] before:bg-[var(--color-border)]',
                className,
            )}
        >
            {items.map((item, idx) => {
                const dotColor = DOT_COLORS[item.variant || 'neutral'];

                return (
                    <div key={idx} className="group relative">
                        {/* Dot indicator */}
                        <div
                            className={cn(
                                'absolute -left-6 top-1.5 h-3 w-3 rounded-full border-2 border-white ring-2 ring-[var(--color-border)]',
                                dotColor,
                            )}
                        />

                        {/* Content */}
                        <div className="space-y-1">
                            <div className="text-sm font-medium text-[var(--color-text)]">
                                {item.title}
                            </div>
                            <div className="flex flex-wrap gap-2 text-xs text-[var(--color-text-muted)]">
                                <span>{item.at}</span>
                                {item.by && (
                                    <>
                                        <span>•</span>
                                        <span>oleh {item.by}</span>
                                    </>
                                )}
                            </div>
                            {item.description && (
                                <p className="mt-1 rounded-lg bg-[var(--color-surface-muted)] p-2.5 text-xs text-[var(--color-text-secondary)]">
                                    {item.description}
                                </p>
                            )}
                        </div>
                    </div>
                );
            })}
        </div>
    );
};
