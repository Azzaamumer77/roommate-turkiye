import { useSyncExternalStore } from 'react';

// Preview storage: kept in this browser only. Phase 2 moves it to the account.
type Key = 'rm.favorites' | 'rm.recent';

const listeners = new Set<() => void>();
const cache = new Map<Key, { raw: string; ids: number[] }>();
const empty: number[] = [];

function read(key: Key): number[] {
    let raw = '[]';

    try {
        raw = localStorage.getItem(key) ?? '[]';
    } catch {
        return empty;
    }

    const hit = cache.get(key);

    if (hit?.raw === raw) {
        return hit.ids;
    }

    let ids: number[] = empty;

    try {
        const parsed: unknown = JSON.parse(raw);
        ids = Array.isArray(parsed) ? parsed.filter(Number.isInteger) : empty;
    } catch {
        ids = empty;
    }

    cache.set(key, { raw, ids });

    return ids;
}

function write(key: Key, ids: number[]) {
    try {
        localStorage.setItem(key, JSON.stringify(ids));
    } catch {
        return;
    }

    listeners.forEach((notify) => notify());
}

function subscribe(notify: () => void) {
    listeners.add(notify);
    window.addEventListener('storage', notify);

    return () => {
        listeners.delete(notify);
        window.removeEventListener('storage', notify);
    };
}

const useIds = (key: Key) =>
    useSyncExternalStore(
        subscribe,
        () => read(key),
        () => empty,
    );

export function useFavorites() {
    const ids = useIds('rm.favorites');

    return {
        ids,
        has: (id: number) => ids.includes(id),
        toggle: (id: number) =>
            write(
                'rm.favorites',
                ids.includes(id) ? ids.filter((x) => x !== id) : [id, ...ids],
            ),
    };
}

export const useRecent = () => useIds('rm.recent');

export function recordRecent(id: number) {
    write(
        'rm.recent',
        [id, ...read('rm.recent').filter((x) => x !== id)].slice(0, 6),
    );
}
