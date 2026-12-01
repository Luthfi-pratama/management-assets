import { Button } from '@/components/ui/button';
import { User } from '@/types/models';
import { CircleHelp, Menu, Search } from 'lucide-react';
import React, { useState } from 'react';
import { CommandSearch } from './command-search';
import { NotificationBell } from './notification-bell';
import { UserMenu } from './user-menu';

interface TopbarProps {
    user: User | null;
    onToggleSidebar?: () => void;
}

export const Topbar: React.FC<TopbarProps> = ({ user, onToggleSidebar }) => {
    const [searchOpen, setSearchOpen] = useState(false);

    return (
        <>
            <header className="sticky top-0 z-30 flex h-[72px] items-center justify-between gap-4 border-b border-[var(--color-border)] bg-white px-4 md:px-8">
                {/* Left: Mobile hamburger & Global Search */}
                <div className="flex max-w-xl flex-1 items-center gap-3">
                    <Button
                        variant="ghost"
                        size="icon"
                        className="lg:hidden"
                        onClick={onToggleSidebar}
                        aria-label="Buka menu navigasi"
                    >
                        <Menu className="h-5 w-5 text-[var(--color-text)]" />
                    </Button>

                    {/* Search Trigger Button (< 640px icon, >= 640px bar) */}
                    <Button
                        variant="ghost"
                        size="icon"
                        className="sm:hidden"
                        onClick={() => setSearchOpen(true)}
                        aria-label="Cari aset atau perintah"
                    >
                        <Search className="h-5 w-5 text-[var(--color-text-secondary)]" />
                    </Button>

                    <button
                        type="button"
                        onClick={() => setSearchOpen(true)}
                        className="relative hidden h-10 w-full max-w-[360px] items-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface-muted)] pl-10 pr-16 text-left text-sm text-[var(--color-text-muted)] transition-all hover:border-[var(--color-border-strong)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent-soft)] sm:flex"
                    >
                        <Search className="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-text-muted)]" />
                        <span className="truncate">
                            Cari aset atau perintah…
                        </span>
                        <span className="absolute right-2.5 top-1/2 hidden -translate-y-1/2 items-center gap-0.5 rounded border border-[var(--color-border)] bg-white px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-text-muted)] md:flex">
                            <span>Ctrl</span>
                            <span>K</span>
                        </span>
                    </button>
                </div>

                {/* Right: Help, Notification Bell & User Menu */}
                <div className="flex items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        className="flex h-9 w-9 items-center justify-center rounded-full text-[var(--color-text-secondary)] transition-colors hover:bg-[var(--color-surface-muted)] focus:outline-none"
                        aria-label="Pusat Bantuan"
                    >
                        <CircleHelp className="h-5 w-5" />
                    </button>

                    <NotificationBell user={user} />

                    <div className="mx-1 h-6 w-px bg-[var(--color-border)]" />

                    <UserMenu user={user} />
                </div>
            </header>

            <CommandSearch
                open={searchOpen}
                onOpenChange={setSearchOpen}
                user={user}
            />
        </>
    );
};
