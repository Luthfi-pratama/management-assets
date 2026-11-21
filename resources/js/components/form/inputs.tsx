import { cn } from '@/lib/utils';
import { ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';

/** Shared input styling (design.md §4.11). */
export const inputClass = (hasError?: boolean) =>
    cn(
        'w-full rounded-[var(--radius-md)] border bg-white px-3 text-sm text-[var(--color-text)] transition-colors placeholder:text-[var(--color-text-muted)] focus:outline-none focus:ring-[3px] disabled:cursor-not-allowed disabled:bg-[var(--color-surface-muted)]',
        hasError
            ? 'border-[var(--color-danger)] focus:ring-[var(--color-danger-soft)]'
            : 'border-[var(--color-border)] hover:border-[var(--color-border-strong)] focus:border-[var(--color-accent)] focus:ring-[var(--color-accent-soft)]',
    );

interface FieldShellProps {
    id: string;
    label: string;
    required?: boolean;
    help?: string;
    error?: string;
    children: ReactNode;
}

/** Label + control + help/error text, used by every form control. */
export function FieldShell({
    id,
    label,
    required,
    help,
    error,
    children,
}: FieldShellProps) {
    return (
        <div className="space-y-1.5">
            <label
                htmlFor={id}
                className="block text-sm font-medium text-[var(--color-text)]"
            >
                {label}
                {required && (
                    <span className="ml-0.5 text-[var(--color-danger)]">*</span>
                )}
            </label>
            {children}
            {error ? (
                <p className="text-xs text-[var(--color-danger)]">{error}</p>
            ) : (
                help && (
                    <p className="text-xs text-[var(--color-text-muted)]">
                        {help}
                    </p>
                )
            )}
        </div>
    );
}

export interface Option {
    value: string | number;
    label: string;
}

interface SelectFieldProps extends Omit<
    SelectHTMLAttributes<HTMLSelectElement>,
    'onChange'
> {
    label: string;
    name: string;
    options: Option[];
    error?: string;
    help?: string;
    placeholder?: string;
    onValueChange: (value: string) => void;
}

export function SelectField({
    label,
    name,
    options,
    error,
    help,
    required,
    placeholder = 'Pilih…',
    value,
    onValueChange,
    ...props
}: SelectFieldProps) {
    return (
        <FieldShell
            id={name}
            label={label}
            required={required}
            help={help}
            error={error}
        >
            <select
                id={name}
                name={name}
                value={value ?? ''}
                required={required}
                aria-invalid={error ? true : undefined}
                onChange={(e) => onValueChange(e.target.value)}
                className={cn(inputClass(Boolean(error)), 'h-10 pr-8')}
                {...props}
            >
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </FieldShell>
    );
}

interface TextareaFieldProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
    label: string;
    name: string;
    error?: string;
    help?: string;
}

export function TextareaField({
    label,
    name,
    error,
    help,
    required,
    ...props
}: TextareaFieldProps) {
    return (
        <FieldShell
            id={name}
            label={label}
            required={required}
            help={help}
            error={error}
        >
            <textarea
                id={name}
                name={name}
                rows={3}
                required={required}
                aria-invalid={error ? true : undefined}
                className={cn(inputClass(Boolean(error)), 'py-2')}
                {...props}
            />
        </FieldShell>
    );
}

interface ToggleFieldProps {
    label: string;
    name: string;
    checked: boolean;
    description?: string;
    error?: string;
    onCheckedChange: (checked: boolean) => void;
}

/** Switch-style checkbox for boolean fields. */
export function ToggleField({
    label,
    name,
    checked,
    description,
    error,
    onCheckedChange,
}: ToggleFieldProps) {
    return (
        <div>
            <label
                htmlFor={name}
                className="flex cursor-pointer items-start justify-between gap-4 rounded-[var(--radius-md)] border border-[var(--color-border)] px-3 py-2.5"
            >
                <span>
                    <span className="block text-sm font-medium text-[var(--color-text)]">
                        {label}
                    </span>
                    {description && (
                        <span className="block text-xs text-[var(--color-text-muted)]">
                            {description}
                        </span>
                    )}
                </span>
                <input
                    id={name}
                    name={name}
                    type="checkbox"
                    role="switch"
                    checked={checked}
                    onChange={(e) => onCheckedChange(e.target.checked)}
                    className="peer sr-only"
                />
                <span
                    aria-hidden="true"
                    className={cn(
                        'relative mt-0.5 inline-flex h-5 w-9 shrink-0 rounded-full transition-colors peer-focus-visible:ring-[3px] peer-focus-visible:ring-[var(--color-accent-soft)]',
                        checked
                            ? 'bg-[var(--color-accent)]'
                            : 'bg-[var(--color-border-strong)]',
                    )}
                >
                    <span
                        className={cn(
                            'absolute top-0.5 h-4 w-4 rounded-full bg-white transition-transform',
                            checked ? 'translate-x-[18px]' : 'translate-x-0.5',
                        )}
                    />
                </span>
            </label>
            {error && (
                <p className="mt-1 text-xs text-[var(--color-danger)]">
                    {error}
                </p>
            )}
        </div>
    );
}

interface CheckboxGroupProps {
    label: string;
    name: string;
    options: Option[];
    value: Array<string | number>;
    required?: boolean;
    help?: string;
    error?: string;
    columns?: 1 | 2;
    onValueChange: (value: Array<string | number>) => void;
}

export function CheckboxGroup({
    label,
    name,
    options,
    value,
    required,
    help,
    error,
    columns = 2,
    onValueChange,
}: CheckboxGroupProps) {
    const toggle = (optionValue: string | number, checked: boolean) =>
        onValueChange(
            checked
                ? [...value, optionValue]
                : value.filter((item) => item !== optionValue),
        );

    return (
        <fieldset className="space-y-1.5">
            <legend className="mb-1.5 text-sm font-medium text-[var(--color-text)]">
                {label}
                {required && (
                    <span className="ml-0.5 text-[var(--color-danger)]">*</span>
                )}
            </legend>
            <div
                className={cn(
                    'grid gap-2',
                    columns === 2 ? 'sm:grid-cols-2' : 'grid-cols-1',
                )}
            >
                {options.map((option) => {
                    const id = `${name}-${option.value}`;
                    const checked = value.includes(option.value);
                    return (
                        <label
                            key={option.value}
                            htmlFor={id}
                            className={cn(
                                'flex cursor-pointer items-center gap-2 rounded-[var(--radius-md)] border px-3 py-2 text-sm transition-colors',
                                checked
                                    ? 'border-[var(--color-accent)] bg-[var(--color-accent-soft)] text-[var(--color-text)]'
                                    : 'border-[var(--color-border)] text-[var(--color-text-secondary)] hover:border-[var(--color-border-strong)]',
                            )}
                        >
                            <input
                                id={id}
                                type="checkbox"
                                checked={checked}
                                onChange={(e) =>
                                    toggle(option.value, e.target.checked)
                                }
                                className="h-4 w-4 rounded border-[var(--color-border-strong)] text-[var(--color-accent)] focus:ring-[var(--color-accent-soft)]"
                            />
                            {option.label}
                        </label>
                    );
                })}
            </div>
            {error ? (
                <p className="text-xs text-[var(--color-danger)]">{error}</p>
            ) : (
                help && (
                    <p className="text-xs text-[var(--color-text-muted)]">
                        {help}
                    </p>
                )
            )}
        </fieldset>
    );
}
