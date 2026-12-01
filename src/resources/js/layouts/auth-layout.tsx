import AppLogoIcon from '@/components/app-logo-icon';
import { SealStamp } from '@/components/seal-stamp';
import { Card, CardContent, CardDescription, CardHeader } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title: string;
    description: string;
}

const container = 'mx-auto flex w-full max-w-[1200px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8';

export default function AuthLayout({ children, title, description }: AuthLayoutProps) {
    const { name } = usePage<SharedData>().props;

    return (
        <div className="bg-background flex min-h-svh flex-col">
            <header className="border-border/80 border-b">
                <div className={cn(container, 'h-16 sm:h-[72px]')}>
                    <Link
                        href={route('home')}
                        className="focus-visible:ring-ring flex min-h-11 min-w-0 items-center gap-2.5 rounded-[8px] focus-visible:ring-[3px] focus-visible:outline-hidden sm:gap-3"
                    >
                        <AppLogoIcon className="size-10 shrink-0 sm:size-11" />
                        <span className="grid min-w-0 leading-tight">
                            <span className="truncate text-[13px] font-semibold sm:text-sm">{name}</span>
                            <span className="text-muted-foreground truncate text-[11px]">Pelayanan surat desa</span>
                        </span>
                    </Link>

                    <Link
                        href={route('home')}
                        className="text-muted-foreground hover:text-foreground focus-visible:ring-ring inline-flex min-h-11 items-center gap-2 rounded-[8px] px-2 text-sm font-medium transition-colors duration-150 ease-out focus-visible:ring-[3px] focus-visible:outline-hidden"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        <span className="sm:hidden">Beranda</span>
                        <span className="hidden sm:inline">Kembali ke beranda</span>
                    </Link>
                </div>
            </header>

            <main className="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6 sm:py-14">
                <div className="w-full max-w-[440px]">
                    <Card>
                        <CardHeader className="px-6 pt-6 pb-6 sm:px-8 sm:pt-7 sm:pb-6">
                            <div className="flex items-start justify-between gap-5">
                                <div className="min-w-0">
                                    <h1 className="font-display text-[28px] leading-[1.12] font-medium tracking-[-0.015em] sm:text-[30px]">
                                        {title}
                                    </h1>
                                    <CardDescription className="mt-2">{description}</CardDescription>
                                </div>
                                <SealStamp size="sm" className="mt-0.5 shrink-0 max-[389px]:hidden" />
                            </div>
                        </CardHeader>
                        <CardContent className="px-6 pb-7 sm:px-8 sm:pb-8">{children}</CardContent>
                    </Card>

                    <p className="text-muted-foreground mt-5 text-center text-xs">Pemerintah Desa · Semua waktu dalam WIB</p>
                </div>
            </main>
        </div>
    );
}
