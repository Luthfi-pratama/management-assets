import React from 'react';

interface PrintLayoutProps {
    children: React.ReactNode;
    toolbar?: React.ReactNode;
}

export const PrintLayout: React.FC<PrintLayoutProps> = ({
    children,
    toolbar,
}) => {
    return (
        <div className="min-h-screen bg-[var(--color-surface-muted)] print:min-h-0 print:bg-white">
            {toolbar && (
                <div className="border-b border-[var(--color-border)] bg-white px-4 py-4 sm:px-8 print:hidden">
                    <div className="mx-auto max-w-[1200px]">{toolbar}</div>
                </div>
            )}
            <main className="mx-auto max-w-[1200px] p-4 sm:p-8 print:max-w-none print:p-0">
                {children}
            </main>
        </div>
    );
};
