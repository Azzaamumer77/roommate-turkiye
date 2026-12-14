import type { PropsWithChildren } from 'react';

export default function SettingsLayout({ children }: PropsWithChildren) {
    return <div className="max-w-2xl min-w-0 space-y-12">{children}</div>;
}
