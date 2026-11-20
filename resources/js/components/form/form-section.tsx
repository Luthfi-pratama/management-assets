import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import React from 'react';

interface FormSectionProps {
    title: string;
    description?: string;
    children: React.ReactNode;
    className?: string;
}

export const FormSection: React.FC<FormSectionProps> = ({
    title,
    description,
    children,
    className,
}) => {
    return (
        <Card className={cn('space-y-4 p-6', className)}>
            <div className="border-b border-[var(--color-border)] pb-3">
                <h3 className="text-base font-semibold tracking-tight text-[var(--color-text)]">
                    {title}
                </h3>
                {description && (
                    <p className="mt-0.5 text-xs text-[var(--color-text-muted)]">
                        {description}
                    </p>
                )}
            </div>
            <div className="space-y-4 pt-1">{children}</div>
        </Card>
    );
};
