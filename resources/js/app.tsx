import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AdminLayout from '@/layouts/admin-layout';
import AuthLayout from '@/layouts/auth-layout';
import PortalLayout from '@/layouts/portal-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'RoomMate Türkiye';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('admin/'):
                return AdminLayout;
            case name.startsWith('settings/'):
                return [PublicLayout, PortalLayout, SettingsLayout];
            case name.startsWith('account/'):
                return [PublicLayout, PortalLayout];
            default:
                return PublicLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        // Only shown when a page takes noticeably long.
        delay: 500,
        color: '#233e88',
    },
});

// Anything that changes data (including login and logout) drops prefetched
// pages, so an older copy, or another person's, is never shown.
for (const event of ['start', 'finish'] as const) {
    router.on(event, ({ detail }) => {
        if (detail.visit.method !== 'get') {
            router.flushAll();
        }
    });
}

// This will set light / dark mode on load...
initializeTheme();
