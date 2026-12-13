import { DirectionProvider } from '@radix-ui/react-direction';
import { LanguageSwitcher, Logo } from '@/components/rm/brand';
import { useLocale, useT } from '@/lib/i18n';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    const t = useT();
    const { dir } = useLocale();

    return (
        <DirectionProvider dir={dir}>
            <div className="flex min-h-svh flex-col bg-muted/50">
                <header className="flex items-center justify-between p-4">
                    <Logo />
                    <LanguageSwitcher />
                </header>
                <main className="flex flex-1 items-start justify-center px-4 py-8 sm:items-center">
                    <div className="grid w-full max-w-md gap-6 rounded-2xl border bg-card p-6 shadow-sm sm:p-8">
                        <div className="space-y-2 text-center">
                            <h1 className="text-2xl font-bold">{t(title)}</h1>
                            <p className="text-sm text-muted-foreground">
                                {t(description)}
                            </p>
                        </div>
                        {children}
                    </div>
                </main>
            </div>
        </DirectionProvider>
    );
}
