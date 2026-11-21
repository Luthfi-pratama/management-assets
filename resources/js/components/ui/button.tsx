import { cn } from '@/lib/utils';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { Loader2 } from 'lucide-react';
import * as React from 'react';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent-soft)] disabled:pointer-events-none disabled:opacity-50 select-none cursor-pointer',
    {
        variants: {
            variant: {
                primary:
                    'bg-[var(--color-primary)] text-white hover:bg-[var(--color-primary-hover)] active:scale-[0.98] font-semibold rounded-full',
                secondary:
                    'bg-white border border-[var(--color-border)] text-[var(--color-text)] hover:bg-[var(--color-surface-muted)] rounded-full',
                dark: 'bg-[var(--color-dark)] text-white hover:opacity-90 rounded-full',
                ghost: 'hover:bg-[var(--color-surface-muted)] text-[var(--color-text)] rounded-xl',
                icon: 'rounded-full bg-[var(--color-surface-muted)] text-[var(--color-text)] hover:bg-[var(--color-border)] w-9 h-9 p-0',
                danger: 'bg-[var(--color-danger)] text-white hover:opacity-90 active:scale-[0.98] font-semibold rounded-full',
                outline:
                    'border border-[var(--color-border)] bg-transparent hover:bg-[var(--color-surface-muted)] rounded-full text-[var(--color-text)]',
            },
            size: {
                default: 'h-9 px-4 py-2',
                sm: 'h-8 px-3 text-xs',
                lg: 'h-11 px-6 text-base font-semibold',
                icon: 'h-9 w-9 p-0',
            },
        },
        defaultVariants: {
            variant: 'secondary',
            size: 'default',
        },
    },
);

export interface ButtonProps
    extends
        React.ButtonHTMLAttributes<HTMLButtonElement>,
        VariantProps<typeof buttonVariants> {
    asChild?: boolean;
    loading?: boolean;
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
    (
        {
            className,
            variant,
            size,
            asChild = false,
            loading = false,
            disabled,
            children,
            ...props
        },
        ref,
    ) => {
        const classes = cn(buttonVariants({ variant, size, className }));

        // Radix Slot requires exactly one child element, so the loading icon
        // is only rendered for real <button> elements.
        if (asChild) {
            return (
                <Slot className={classes} ref={ref} {...props}>
                    {children}
                </Slot>
            );
        }

        return (
            <button
                type="button"
                className={classes}
                ref={ref}
                disabled={disabled || loading}
                {...props}
            >
                {loading && <Loader2 className="h-4 w-4 animate-spin" />}
                {children}
            </button>
        );
    },
);
Button.displayName = 'Button';

export { Button, buttonVariants };
