import { TechnicianField } from './enums';

export interface User {
    id: number;
    name: string;
    username: string;
    email: string;
    email_verified_at?: string | null;
    nip?: string | null;
    phone?: string | null;
    technician_field?: TechnicianField | string | null;
    is_ticket_coordinator: boolean;
    must_change_password?: boolean;
    roles: string[];
    permissions: string[];
    unit_ids: number[];
    unread_notifications_count: number;
}

export interface Unit {
    id: number;
    code: string;
    name: string;
    head_user_id?: number | null;
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface NotificationItem {
    id: string;
    type: string;
    data: {
        type?: string;
        title: string;
        body: string;
        url?: string | null;
        icon?: string | null;
        variant?: 'info' | 'success' | 'warning' | 'danger';
    };
    read_at?: string | null;
    created_at: string;
}

export interface Paginator<T> {
    data: T[];
    current_page: number;
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    flash?: {
        status?: string | null;
        success?: string | null;
        error?: string | null;
    };
    [key: string]: unknown;
};
