import AppLogoIcon from '@/components/app-logo-icon';
import { LandingLetterPreview } from '@/components/landing-letter';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';

const container = 'mx-auto w-full max-w-[1200px] px-4 min-[360px]:px-5 sm:px-6 lg:px-8';

function ActionLink({ href, className, children }: { href: string; className?: string; children: ReactNode }) {
    return (
        <Link
            href={href}
            className={cn(
                'bg-landing-ink text-landing-paper hover:bg-landing-deep focus-visible:ring-landing-accent inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-5 text-sm font-medium whitespace-nowrap transition-[background-color,color,border-color,transform] duration-150 ease-out focus-visible:ring-4 focus-visible:outline-hidden active:scale-[0.98]',
                className,
            )}
        >
            {children}
        </Link>
    );
}

export default function Welcome() {
    const { auth, navigation } = usePage<SharedData>().props;

    return (
        <>
            <Head title="SIMPEL-DESA · Pelayanan surat desa">
                <meta name="description" content="Ajukan surat desa dan pantau statusnya. Batas waktu 24–72 jam dalam WIB." />
            </Head>

            <div className="bg-landing-paper text-landing-ink selection:bg-landing-ink selection:text-landing-paper flex min-h-svh flex-col">
                <header className="border-landing-soft/70 border-b">
                    <div className="mx-auto flex h-16 w-full max-w-[1200px] items-center justify-between gap-4 px-4 min-[360px]:px-5 sm:h-[72px] sm:px-6 lg:px-8">
                        <Link
                            href={route('home')}
                            className="focus-visible:ring-landing-accent flex min-h-11 min-w-0 items-center gap-2.5 rounded-[8px] focus-visible:ring-4 focus-visible:outline-hidden sm:gap-3"
                        >
                            <span className="flex size-10 shrink-0 items-center justify-center sm:size-12">
                                <AppLogoIcon className="size-10 sm:size-12" />
                            </span>
                            <span className="grid min-w-0 leading-tight">
                                <span className="truncate text-[13px] font-semibold sm:text-[14px]">SIMPEL-DESA</span>
                                <span className="text-landing-deep truncate text-[11px] max-[359px]:hidden">Pelayanan surat desa</span>
                            </span>
                        </Link>

                        <div className="flex shrink-0 items-center gap-1 sm:gap-2">
                            {auth.user ? (
                                <ActionLink href={navigation.home} className="min-h-11 px-4">
                                    Buka aplikasi
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </ActionLink>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        className="text-landing-deep hover:text-landing-ink focus-visible:ring-landing-accent inline-flex min-h-11 items-center rounded-[6px] px-2 text-sm font-medium transition-colors focus-visible:ring-4 focus-visible:outline-hidden"
                                    >
                                        Masuk
                                    </Link>
                                    <ActionLink href={route('register')} className="min-h-11 px-4">
                                        Daftar
                                    </ActionLink>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                <main className="flex flex-1 items-center">
                    <section
                        className={cn(
                            container,
                            'grid w-full items-center gap-12 py-10 sm:py-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.95fr)] lg:gap-16 lg:py-16',
                        )}
                    >
                        <div className="max-w-[560px]">
                            <h1 className="font-display text-[40px] leading-[1.05] font-medium tracking-[-0.02em] text-balance sm:text-[50px] lg:text-[60px] lg:tracking-[-0.03em]">
                                Surat desa, dari permohonan sampai selesai
                            </h1>

                            <p className="text-landing-deep mt-6 max-w-[46ch] text-[17px] leading-[1.6]">
                                Warga mengajukan permohonan dan memantau statusnya. Perangkat desa memproses sesuai batas waktu 24–72 jam.
                            </p>

                            <div className="mt-8">
                                {auth.user ? (
                                    <ActionLink href={navigation.home}>
                                        Buka aplikasi
                                        <ArrowRight className="size-4" aria-hidden="true" />
                                    </ActionLink>
                                ) : (
                                    <ActionLink href={route('register')}>
                                        Ajukan surat
                                        <ArrowRight className="size-4" aria-hidden="true" />
                                    </ActionLink>
                                )}
                            </div>
                        </div>

                        <div className="mx-auto w-full max-w-[520px] lg:mr-0" aria-hidden="true">
                            <div className="bg-landing-deep relative rounded-[24px] p-5 sm:p-6 lg:p-8">
                                <div className="text-landing-paper/65 flex items-center justify-between gap-4 text-[11px]">
                                    <span>Arsip permohonan</span>
                                    <span className="tabular-nums">26 Nov 2026</span>
                                </div>
                                <LandingLetterPreview className="mt-5 sm:mt-6" />
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="bg-landing-paper">
                    <div
                        className={cn(container, 'text-landing-deep flex flex-col gap-2 py-6 text-xs md:flex-row md:items-center md:justify-between')}
                    >
                        <p>
                            <span className="text-landing-ink font-semibold">SIMPEL-DESA</span> · Pemerintah Desa · Pelayanan surat desa
                        </p>
                        <p>Semua waktu dalam WIB</p>
                    </div>
                </footer>
            </div>
        </>
    );
}
