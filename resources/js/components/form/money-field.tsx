import { cn } from '@/lib/utils';
import React, { useEffect, useState } from 'react';

interface MoneyFieldProps extends Omit<
    React.InputHTMLAttributes<HTMLInputElement>,
    'onChange' | 'value'
> {
    value?: number | string;
    onValueChange?: (val: number) => void;
    error?: string;
    label?: string;
    required?: boolean;
}

export const MoneyField: React.FC<MoneyFieldProps> = ({
    value,
    onValueChange,
    error,
    label,
    required,
    className,
    placeholder = '0',
    ...props
}) => {
    const formatDisplay = (num: number | string | undefined): string => {
        if (num === undefined || num === null || num === '') return '';
        const parsed = typeof num === 'string' ? parseFloat(num) : num;
        if (isNaN(parsed)) return '';
        return new Intl.NumberFormat('id-ID').format(parsed);
    };

    const [displayVal, setDisplayVal] = useState(formatDisplay(value));

    useEffect(() => {
        setDisplayVal(formatDisplay(value));
    }, [value]);

    const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        // Strip non-digits
        const raw = e.target.value.replace(/\D/g, '');
        if (raw === '') {
            setDisplayVal('');
            onValueChange?.(0);
            return;
        }

        const numeric = parseInt(raw, 10);
        setDisplayVal(new Intl.NumberFormat('id-ID').format(numeric));
        onValueChange?.(numeric);
    };

    return (
        <div className="w-full space-y-1.5">
            {label && (
                <label className="block text-sm font-medium text-[var(--color-text)]">
                    {label}{' '}
                    {required && (
                        <span className="text-[var(--color-danger)]">*</span>
                    )}
                </label>
            )}
            <div className="relative">
                <span className="absolute left-3.5 top-1/2 -translate-y-1/2 select-none text-xs font-semibold text-[var(--color-text-muted)]">
                    Rp
                </span>
                <input
                    type="text"
                    value={displayVal}
                    onChange={handleChange}
                    placeholder={placeholder}
                    className={cn(
                        'h-10 w-full rounded-[var(--radius-md)] border bg-white pl-10 pr-3 text-sm tabular-nums text-[var(--color-text)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)]',
                        error
                            ? 'border-[var(--color-danger)]'
                            : 'border-[var(--color-border)]',
                        className,
                    )}
                    {...props}
                />
            </div>
            {error && (
                <p className="text-xs text-[var(--color-danger)]">{error}</p>
            )}
        </div>
    );
};
