import { MobileBottomNav } from '@/components/app/mobile-bottom-nav';
import { Sidebar } from '@/components/app/sidebar';
import { Topbar } from '@/components/app/topbar';
import { PageProps } from '@/types/models';
import { usePage } from '@inertiajs/react';
import React, { useEffect, useState } from 'react';
import { toast, Toaster } from 'sonner';

interface AppLayoutProps {
    children: React.ReactNode;
}

export const AppLayout: React.FC<AppLayoutProps> = ({ children }) => {
    const { auth, flash } = usePage<PageProps>().props;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    // Flash message listeners
    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
        if (flash?.status) {
            toast.info(flash.status);
        }
    }, [flash]);

    return (
        <div className="flex min-h-screen flex-col bg-[var(--color-bg)] antialiased">
            <Toaster position="top-right" richColors closeButton />

            <div className="flex flex-1 overflow-hidden">
                {/* Desktop Sidebar (>= 1024px) */}
                <div className="hidden lg:block">
                    <Sidebar
                        user={auth.user}
                        className="sticky top-0 h-screen"
                    />
                </div>

                {/* Mobile Drawer (< 1024px) */}
                {sidebarOpen && (
                    <div className="fixed inset-0 z-50 lg:hidden">
                        {/* Backdrop */}
                        <div
                            className="backdrop-blur-xs fixed inset-0 bg-black/40 transition-opacity"
                            onClick={() => setSidebarOpen(false)}
                        />
                        {/* Drawer */}
                        <div className="animate-in slide-in-from-left fixed inset-y-0 left-0 z-50 w-[260px] bg-white shadow-pop duration-200">
                            <Sidebar
                                user={auth.user}
                                className="h-full w-full border-r-0"
                                onItemClick={() => setSidebarOpen(false)}
                            />
                        </div>
                    </div>
                )}

                {/* Main Content Area */}
                <div className="flex min-w-0 flex-1 flex-col">
                    <Topbar
                        user={auth.user}
                        onToggleSidebar={() => setSidebarOpen(!sidebarOpen)}
                    />

                    <main className="mx-auto w-full max-w-[1440px] flex-1 p-4 pb-20 sm:pb-8 md:p-8">
                        {children}
                    </main>
                </div>
            </div>

            {/* Mobile Bottom Navigation (< 640px) */}
            <MobileBottomNav />
        </div>
    );
};
