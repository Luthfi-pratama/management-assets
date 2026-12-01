import { cn } from '@/lib/utils';
import { ChevronDown } from 'lucide-react';

interface FilterSelectProps {
    label: string;
    value: string;
    options: Array<{ value: string; label: string }>;
    onChange: (value: string) => void;
}

/** Pill-shaped filter dropdown for table toolbars (design.md §4.8, §4.10). */
export function FilterSelect({
    label,
    value,
    options,
    onChange,
}: FilterSelectProps) {
    return (
        <div className="relative min-w-0 max-w-full sm:max-w-[15rem]">
            <select
                aria-label={label}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                className={cn(
                    'h-9 w-full max-w-full appearance-none truncate rounded-full border border-[var(--color-border)] bg-white pl-4 pr-9 text-sm text-[var(--color-text)] hover:bg-[var(--color-surface-muted)] focus:outline-none focus:ring-[3px] focus:ring-[var(--color-accent-soft)]',
                )}
            >
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]"
            />
        </div>
    );
}

export const STATUS_FILTER_OPTIONS = [
    { value: 'all', label: 'Semua status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];
