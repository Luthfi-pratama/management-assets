import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

/**
 * Keeps list filters in the query string. Text filters are debounced so the
 * server is not hit on every keystroke.
 */
export function useFilters<T extends Record<string, string>>(
    url: string,
    initial: T,
    debounceMs = 350,
) {
    const [filters, setFilters] = useState<T>(initial);
    const firstRender = useRef(true);

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }

        const timeout = setTimeout(() => {
            const query = Object.fromEntries(
                Object.entries(filters).filter(
                    ([, value]) => value !== '' && value !== 'all',
                ),
            );
            router.get(url, query, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, debounceMs);

        return () => clearTimeout(timeout);
    }, [filters, url, debounceMs]);

    const setFilter = (key: keyof T, value: string) =>
        setFilters((current) => ({ ...current, [key]: value }));

    return { filters, setFilter };
}
