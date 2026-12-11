import { NotificationItem, User } from '@/types/models';
import { Link, router } from '@inertiajs/react';
import * as DropdownMenu from '@radix-ui/react-dropdown-menu';
import { Bell, CheckCheck } from 'lucide-react';
import React, { useCallback, useEffect, useState } from 'react';

interface NotificationBellProps {
    user: User | null;
}

export const NotificationBell: React.FC<NotificationBellProps> = ({ user }) => {
    const [unreadCount, setUnreadCount] = useState(
        user?.unread_notifications_count || 0,
    );
    const [notifications, setNotifications] = useState<NotificationItem[]>([]);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        setUnreadCount(user?.unread_notifications_count || 0);
    }, [user?.unread_notifications_count]);

    const loadNotifications = useCallback(async () => {
        try {
            const res = await fetch('/notifications/unread');
            if (res.ok) {
                const data = await res.json();
                setNotifications(data.notifications || []);
                setUnreadCount(data.unread_count ?? 0);
            }
        } catch {
            // Silently fail
        }
    }, []);

    useEffect(() => {
        if (!user) return;
        const timer = setInterval(() => {
            void loadNotifications();
        }, 60000);
        return () => clearInterval(timer);
    }, [user, loadNotifications]);

    const handleMarkAllRead = () => {
        router.post(
            '/notifications/mark-all-read',
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setUnreadCount(0);
                    setNotifications([]);
                },
            },
        );
    };

    return (
        <DropdownMenu.Root
            open={open}
            onOpenChange={(nextOpen) => {
                setOpen(nextOpen);
                if (nextOpen) {
                    loadNotifications();
                }
            }}
        >
            <DropdownMenu.Trigger asChild>
                <button
                    type="button"
                    className="relative flex h-9 w-9 items-center justify-center rounded-full text-[var(--color-text-secondary)] transition-colors hover:bg-[var(--color-surface-muted)] focus:outline-none"
                    aria-label="Notifikasi"
                >
                    <Bell className="h-5 w-5" />
                    {unreadCount > 0 && (
                        <span className="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-[var(--color-accent)] ring-2 ring-white" />
                    )}
                </button>
            </DropdownMenu.Trigger>

            <DropdownMenu.Portal>
                <DropdownMenu.Content
                    align="end"
                    sideOffset={8}
                    className="animate-in fade-in-0 zoom-in-95 z-50 w-80 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-3 shadow-pop"
                >
                    <div className="mb-2 flex items-center justify-between border-b border-[var(--color-border)] pb-2">
                        <div className="text-xs font-semibold text-[var(--color-text)]">
                            Notifikasi ({unreadCount})
                        </div>
                        {unreadCount > 0 && (
                            <button
                                type="button"
                                onClick={handleMarkAllRead}
                                className="flex items-center gap-1 text-[11px] text-[var(--color-accent)] hover:underline"
                            >
                                <CheckCheck className="h-3.5 w-3.5" />
                                <span>Tandai dibaca</span>
                            </button>
                        )}
                    </div>

                    <div className="max-h-64 space-y-1 overflow-y-auto">
                        {notifications.length === 0 ? (
                            <div className="py-6 text-center text-xs text-[var(--color-text-muted)]">
                                Tidak ada notifikasi baru
                            </div>
                        ) : (
                            notifications.map((item) => (
                                <Link
                                    key={item.id}
                                    href={item.data.url || '/notifications'}
                                    onClick={() => setOpen(false)}
                                    className="block space-y-0.5 rounded-lg p-2 text-xs transition-colors hover:bg-[var(--color-surface-muted)]"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold text-[var(--color-text)]">
                                            {item.data.title}
                                        </span>
                                        {(
                                            item as unknown as {
                                                created_at_human?: string;
                                            }
                                        ).created_at_human && (
                                            <span className="shrink-0 text-[10px] text-[var(--color-text-muted)]">
                                                {
                                                    (
                                                        item as unknown as {
                                                            created_at_human?: string;
                                                        }
                                                    ).created_at_human
                                                }
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-[var(--color-text-muted)]">
                                        {item.data.body}
                                    </div>
                                </Link>
                            ))
                        )}
                    </div>

                    <div className="mt-2 border-t border-[var(--color-border)] pt-2 text-center">
                        <Link
                            href="/notifications"
                            onClick={() => setOpen(false)}
                            className="text-xs font-medium text-[var(--color-accent)] hover:underline"
                        >
                            Lihat semua notifikasi
                        </Link>
                    </div>
                </DropdownMenu.Content>
            </DropdownMenu.Portal>
        </DropdownMenu.Root>
    );
};
