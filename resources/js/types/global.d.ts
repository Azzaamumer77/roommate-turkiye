import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            preview: boolean;
            site: {
                email: string | null;
                phone: string | null;
                whatsapp: string | null;
                social: Record<string, string>;
            };
            unread: number;
            map: import('@/lib/map').MapSettings;
            translations: Record<string, string>;
            locale: {
                current: string;
                dir: 'ltr' | 'rtl';
                available: { code: string; name: string }[];
            };
            auth: Auth;
            sidebarOpen: boolean;
            moderationQueue?: number | null;
            [key: string]: unknown;
        };
    }
}
