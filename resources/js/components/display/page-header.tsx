import React from 'react';

interface PageHeaderProps {
    title: string;
    description?: string;
    actions?: React.ReactNode;
}

export const PageHeader: React.FC<PageHeaderProps> = ({
    title,
    description,
    actions,
}) => {
    return (
        <div className="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight text-[var(--color-text)] md:text-3xl">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 text-sm text-[var(--color-text-muted)]">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="mt-2 flex items-center gap-2 sm:mt-0">
                    {actions}
                </div>
            )}
        </div>
    );
};
