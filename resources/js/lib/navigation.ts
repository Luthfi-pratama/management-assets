import { User } from '@/types/models';
import { can, hasRole } from './permissions';

export interface NavItem {
    title: string;
    href: string;
    icon: string;
    badgeKey?: 'unread_tickets' | 'pending_approvals' | 'unread_notifications';
    permission?: string | string[];
    roles?: string[];
    exact?: boolean;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

/**
 * Navigation configuration based on docs/design.md §5
 */
export const NAVIGATION_CONFIG: NavGroup[] = [
    {
        title: 'UMUM',
        items: [
            {
                title: 'Dashboard',
                href: '/dashboard',
                icon: 'LayoutDashboard',
                exact: true,
            },
            {
                title: 'Daftar Aset',
                href: '/assets',
                icon: 'Boxes',
                permission: 'asset.view',
            },
            {
                title: 'Scan QR',
                href: '/scan',
                icon: 'ScanLine',
            },
        ],
    },
    {
        title: 'OPERASIONAL',
        items: [
            {
                title: 'Tiket Kerusakan',
                href: '/tickets',
                icon: 'Wrench',
                badgeKey: 'unread_tickets',
                permission: 'ticket.view',
            },
            {
                title: 'PM & Kalibrasi',
                href: '/maintenance',
                icon: 'CalendarCheck',
                permission: 'maintenance.view',
            },
            {
                title: 'Penerimaan Aset',
                href: '/receipts',
                icon: 'PackageCheck',
                permission: 'receipt.view',
            },
            {
                title: 'Peminjaman',
                href: '/loans',
                icon: 'ArrowLeftRight',
                permission: 'loan.view',
            },
            {
                title: 'Mutasi',
                href: '/mutations',
                icon: 'Truck',
                permission: 'mutation.view',
            },
            {
                title: 'Stock Opname',
                href: '/stock-opnames',
                icon: 'ClipboardList',
                permission: 'opname.view',
            },
            {
                title: 'Penghapusan',
                href: '/disposals',
                icon: 'ArchiveX',
                permission: 'disposal.view',
            },
            {
                title: 'Persetujuan',
                href: '/approvals',
                icon: 'Stamp',
                badgeKey: 'pending_approvals',
                permission: ['mutation.approve', 'disposal.approve'],
            },
            {
                title: 'Garansi & Kontrak',
                href: '/contracts',
                icon: 'FileText',
                permission: 'contract.view',
            },
        ],
    },
    {
        title: 'LAPORAN',
        items: [
            {
                title: 'Laporan',
                href: '/reports',
                icon: 'FileBarChart',
                permission: [
                    'report.asset',
                    'report.unit',
                    'report.service',
                    'report.executive',
                ],
            },
            {
                title: 'Audit Log',
                href: '/audit-logs',
                icon: 'ShieldCheck',
                permission: 'audit.view',
            },
        ],
    },
    {
        title: 'PENGATURAN',
        items: [
            {
                title: 'Master Data',
                href: '/master-data',
                icon: 'Database',
                permission: 'master.view',
            },
            {
                title: 'Pengguna & Role',
                href: '/users',
                icon: 'Users',
                permission: 'user.manage',
            },
            {
                title: 'Delegasi Persetujuan',
                href: '/delegations',
                icon: 'UserCog',
                roles: ['PEJABAT_PERSETUJUAN', 'MANAJEMEN'],
            },
            {
                title: 'Garansi & Kontrak',
                href: '/contracts',
                icon: 'FileBadge',
                permission: 'contract.view',
            },
            {
                title: 'Konfigurasi',
                href: '/settings',
                icon: 'Settings',
                permission: 'settings.manage',
            },
            {
                title: 'Design System',
                href: '/design-system',
                icon: 'Palette',
                roles: ['SUPER_ADMIN'],
            },
        ],
    },
    {
        title: 'DUKUNGAN',
        items: [
            {
                title: 'Bantuan',
                href: '/help',
                icon: 'CircleHelp',
            },
        ],
    },
];

/**
 * Filter navigation groups and items for a specific user.
 */
export function getFilteredNavigation(user: User | null): NavGroup[] {
    if (!user) return [];

    return NAVIGATION_CONFIG.map((group) => {
        const filteredItems = group.items.filter((item) => {
            // Check roles if defined
            if (item.roles && !hasRole(user, item.roles)) {
                return false;
            }

            // Check permissions if defined
            if (item.permission && !can(user, item.permission)) {
                return false;
            }

            return true;
        });

        return {
            ...group,
            items: filteredItems,
        };
    }).filter((group) => group.items.length > 0);
}
