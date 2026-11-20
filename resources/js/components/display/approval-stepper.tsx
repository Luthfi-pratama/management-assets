import { cn } from '@/lib/utils';
import { Check } from 'lucide-react';
import React from 'react';

export interface StepItem {
    title: string;
    description?: string;
    status: 'completed' | 'active' | 'pending';
}

interface ApprovalStepperProps {
    steps: StepItem[];
    className?: string;
}

export const ApprovalStepper: React.FC<ApprovalStepperProps> = ({
    steps,
    className,
}) => {
    return (
        <div className={cn('w-full py-4', className)}>
            <div className="relative flex items-center justify-between">
                {/* Horizontal line */}
                <div className="absolute left-6 right-6 top-4 -z-0 h-0.5 bg-[var(--color-border)]" />

                {steps.map((step, idx) => {
                    const isCompleted = step.status === 'completed';
                    const isActive = step.status === 'active';

                    return (
                        <div
                            key={idx}
                            className="relative z-10 flex flex-1 flex-col items-center text-center"
                        >
                            <div
                                className={cn(
                                    'flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold transition-all',
                                    isCompleted &&
                                        'shadow-xs bg-[var(--color-success)] text-white',
                                    isActive &&
                                        'border-2 border-[var(--color-primary)] bg-white text-[var(--color-primary)] ring-4 ring-[var(--color-primary-soft)]',
                                    step.status === 'pending' &&
                                        'border border-[var(--color-border)] bg-[var(--color-surface-muted)] text-[var(--color-text-muted)]',
                                )}
                            >
                                {isCompleted ? (
                                    <Check className="h-4 w-4 stroke-[2.5]" />
                                ) : (
                                    idx + 1
                                )}
                            </div>
                            <div className="mt-2">
                                <div
                                    className={cn(
                                        'text-xs font-medium',
                                        isActive
                                            ? 'font-semibold text-[var(--color-text)]'
                                            : 'text-[var(--color-text-secondary)]',
                                    )}
                                >
                                    {step.title}
                                </div>
                                {step.description && (
                                    <div className="mt-0.5 text-[11px] text-[var(--color-text-muted)]">
                                        {step.description}
                                    </div>
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
};
