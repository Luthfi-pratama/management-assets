import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';

/**
 * Format number to Indonesian Rupiah (e.g. "Rp 1.500.000")
 */
export function formatRupiah(
    value: number | string | null | undefined,
): string {
    if (value === null || value === undefined || value === '') return 'Rp 0';
    const num = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(num)) return 'Rp 0';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(num);
}

/**
 * Format standard number with Indonesian thousand separator (e.g. "1.250")
 */
export function formatNumber(
    value: number | string | null | undefined,
): string {
    if (value === null || value === undefined || value === '') return '0';
    const num = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(num)) return '0';

    return new Intl.NumberFormat('id-ID').format(num);
}

/**
 * Format compact numbers (e.g. 1.800 -> "1,8 rb", 2.500.000 -> "2,5 jt")
 */
export function formatCompact(
    value: number | string | null | undefined,
): string {
    if (value === null || value === undefined || value === '') return '0';
    const num = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(num)) return '0';

    if (Math.abs(num) >= 1_000_000_000) {
        return (
            (num / 1_000_000_000).toLocaleString('id-ID', {
                maximumFractionDigits: 1,
            }) + ' M'
        );
    }
    if (Math.abs(num) >= 1_000_000) {
        return (
            (num / 1_000_000).toLocaleString('id-ID', {
                maximumFractionDigits: 1,
            }) + ' jt'
        );
    }
    if (Math.abs(num) >= 1_000) {
        return (
            (num / 1_000).toLocaleString('id-ID', {
                maximumFractionDigits: 1,
            }) + ' rb'
        );
    }

    return num.toLocaleString('id-ID');
}

/**
 * Format date to Indonesian string (e.g. "20 November 2026")
 */
export function formatDate(
    date: string | Date | null | undefined,
    pattern: string = 'dd MMMM yyyy',
): string {
    if (!date) return '-';
    try {
        const parsed = typeof date === 'string' ? parseISO(date) : date;
        return format(parsed, pattern, { locale: id });
    } catch {
        return '-';
    }
}

/**
 * Format datetime to Indonesian string (e.g. "20 Nov 2026, 14:30 WIB")
 */
export function formatDateTime(
    date: string | Date | null | undefined,
    pattern: string = 'dd MMM yyyy, HH:mm',
): string {
    if (!date) return '-';
    try {
        const parsed = typeof date === 'string' ? parseISO(date) : date;
        return `${format(parsed, pattern, { locale: id })} WIB`;
    } catch {
        return '-';
    }
}
