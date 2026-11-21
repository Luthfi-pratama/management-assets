import { cn } from '@/lib/utils';
import type { LucideIcon } from 'lucide-react';
import { forwardRef, InputHTMLAttributes } from 'react';

interface FieldProps extends InputHTMLAttributes<HTMLInputElement> {
    label: string;
    icon?: LucideIcon;
    error?: string;
}

export const Field = forwardRef<HTMLInputElement, FieldProps>(
    ({ label, icon: Icon, error, required, id, className, ...props }, ref) => {
        const inputId = id ?? props.name;

        return (
            <div className="space-y-1.5">
                <label
                    htmlFor={inputId}
                    className="block text-sm font-medium text-[var(--color-text)]"
                >
                    {label}
                    {required && (
                        <span className="ml-0.5 text-[var(--color-danger)]">
                            *
                        </span>
                    )}
                </label>
                <div className="relative">
                    {Icon && (
                        <Icon
                            aria-hidden="true"
                            className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]"
                        />
                    )}
                    <input
                        ref={ref}
                        id={inputId}
                        required={required}
                        aria-invalid={error ? true : undefined}
                        className={cn(
                            'h-10 w-full rounded-[var(--radius-md)] border bg-white pr-3 text-sm text-[var(--color-text)] transition-colors focus:outline-none focus:ring-[3px]',
                            Icon ? 'pl-10' : 'pl-3',
                            error
                                ? 'border-[var(--color-danger)] focus:ring-[var(--color-danger-soft)]'
                                : 'border-[var(--color-border)] hover:border-[var(--color-border-strong)] focus:border-[var(--color-accent)] focus:ring-[var(--color-accent-soft)]',
                            className,
                        )}
                        {...props}
                    />
                </div>
                {error && (
                    <p className="text-xs text-[var(--color-danger)]">
                        {error}
                    </p>
                )}
            </div>
        );
    },
);
Field.displayName = 'Field';
