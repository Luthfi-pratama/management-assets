import { EmptyState } from '@/components/display/empty-state';
import { PageHeader } from '@/components/display/page-header';
import { PillTabs } from '@/components/display/pill-tabs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { AppLayout } from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { Paginator } from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';

interface NotifRow {
    id: string;
    type: string;
    title: string;
    body: string;
    url: string | null;
    read_at: string | null;
    created_at_human: string | null;
}

interface NotificationsProps {
    notifications: Paginator<NotifRow>;
    filter: string;
    unreadCount: number;
}

export default function NotificationsIndex({
    notifications,
    filter,
    unreadCount,
}: NotificationsProps) {
    return (
        <AppLayout>
            <Head title="Notifikasi" />

            <PageHeader
                title="Pusat Notifikasi"
                description={`${unreadCount} notifikasi belum dibaca.`}
                actions={
                    unreadCount > 0 && (
                        <Button
                            variant="secondary"
                            onClick={() =>
                                router.post(
                                    route('notifications.mark-all-read'),
                                )
                            }
                        >
                            <CheckCheck className="h-4 w-4" />
                            <span>Tandai Semua Dibaca</span>
                        </Button>
                    )
                }
            />

            <div className="mb-4">
                <PillTabs
                    tabs={[
                        {
                            key: 'all',
                            label: 'Semua',
                            href: route('notifications.index', {
                                filter: 'all',
                            }),
                        },
                        {
                            key: 'unread',
                            label: `Belum Dibaca (${unreadCount})`,
                            href: route('notifications.index', {
                                filter: 'unread',
                            }),
                        },
                    ]}
                    activeKey={filter}
                    ariaLabel="Filter notifikasi"
                />
            </div>

            {notifications.data.length === 0 ? (
                <Card className="p-8">
                    <EmptyState
                        icon={Bell}
                        title="Tidak ada notifikasi"
                        description="Semua pemberitahuan sistem akan muncul di sini."
                    />
                </Card>
            ) : (
                <div className="space-y-2.5">
                    {notifications.data.map((n) => (
                        <Card
                            key={n.id}
                            className={cn(
                                'p-4 transition',
                                !n.read_at &&
                                    'bg-[var(--color-accent-soft)]/30 border-[var(--color-accent)]',
                            )}
                        >
                            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <div className="flex items-center gap-2">
                                        {!n.read_at && (
                                            <span className="h-2 w-2 rounded-full bg-[var(--color-accent)]" />
                                        )}
                                        <span className="text-sm font-semibold text-[var(--color-text)]">
                                            {n.title}
                                        </span>
                                        <span className="text-xs text-[var(--color-text-muted)]">
                                            {n.created_at_human}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-sm text-[var(--color-text-secondary)]">
                                        {n.body}
                                    </p>
                                </div>

                                <div className="flex items-center gap-2">
                                    {n.url && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            asChild
                                        >
                                            <Link href={n.url}>Buka</Link>
                                        </Button>
                                    )}
                                    {!n.read_at && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'notifications.mark-read',
                                                        n.id,
                                                    ),
                                                )
                                            }
                                        >
                                            Tandai Dibaca
                                        </Button>
                                    )}
                                </div>
                            </div>
                        </Card>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
