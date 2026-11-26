import AppLogoIcon from '@/components/app-logo-icon';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title: string;
    description: string;
}

export default function AuthLayout({ children, title, description }: AuthLayoutProps) {
    const { name } = usePage<SharedData>().props;

    return (
        <div className="grid min-h-svh lg:grid-cols-2">
            <aside className="bg-primary-soft relative hidden overflow-hidden p-10 lg:flex lg:flex-col lg:justify-between xl:p-14">
                <div className="border-primary/10 pointer-events-none absolute -top-16 -right-16 size-56 rounded-full border" aria-hidden="true" />
                <div className="bg-card/40 pointer-events-none absolute -bottom-24 -left-12 size-72 rounded-full" aria-hidden="true" />

                <Link href={route('home')} className="relative flex items-center gap-3">
                    <span className="bg-primary text-primary-foreground flex size-11 items-center justify-center rounded-2xl">
                        <AppLogoIcon className="size-5" />
                    </span>
                    <span className="text-lg font-extrabold">{name}</span>
                </Link>

                <div className="relative flex flex-col gap-8">
                    <svg viewBox="0 0 400 260" className="w-full max-w-sm" role="img" aria-label="Ilustrasi kantor desa dan surat warga">
                        <circle cx="318" cy="54" r="34" className="fill-accent/60" />
                        <path d="M20 224h360" className="stroke-border" strokeWidth="3" strokeLinecap="round" />
                        <path d="M58 224V128l92-56 92 56v96" className="fill-card stroke-border" strokeWidth="3" strokeLinejoin="round" />
                        <path d="M58 128l92-56 92 56" className="fill-card stroke-border" strokeWidth="3" strokeLinejoin="round" />
                        <rect x="100" y="156" width="56" height="68" rx="10" className="fill-primary-soft" />
                        <rect x="176" y="156" width="44" height="34" rx="8" className="fill-primary-soft" />
                        <circle cx="150" cy="112" r="14" className="fill-accent/70" />
                        <rect x="238" y="146" width="112" height="76" rx="14" className="fill-card stroke-border" strokeWidth="3" />
                        <path
                            d="M250 160l44 32 44-32"
                            className="stroke-primary"
                            strokeWidth="4"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            fill="none"
                        />
                        <path d="M250 210l34-28M328 210l-34-28" className="stroke-border" strokeWidth="3" strokeLinecap="round" fill="none" />
                        <path d="M20 224c18-18 38-18 58 0" className="fill-primary/10" />
                        <path d="M330 224c14-14 30-14 46 0" className="fill-primary/10" />
                    </svg>

                    <div className="max-w-md space-y-3">
                        <p className="text-primary text-sm font-bold">Pelayanan desa, satu pintu</p>
                        <p className="text-2xl leading-snug font-extrabold text-balance">Surat Anda tercatat rapi, prosesnya bisa dipantau.</p>
                        <p className="text-muted-foreground text-base leading-relaxed">
                            Ajukan permohonan secara mandiri, lalu lihat perkembangannya tanpa perlu datang berulang kali ke kantor desa.
                        </p>
                    </div>
                </div>

                <p className="text-muted-foreground relative text-sm">Waktu layanan dalam WIB</p>
            </aside>

            <main className="flex flex-col items-center justify-center gap-6 px-4 py-10 sm:px-6">
                <Link href={route('home')} className="flex items-center gap-3 lg:hidden">
                    <span className="bg-primary text-primary-foreground flex size-11 items-center justify-center rounded-2xl">
                        <AppLogoIcon className="size-5" />
                    </span>
                    <span className="text-lg font-extrabold">{name}</span>
                </Link>

                <Card className="w-full max-w-md">
                    <CardHeader className="px-6 pt-6 text-center md:px-8 md:pt-8">
                        <CardTitle className="text-3xl font-extrabold tracking-tight">{title}</CardTitle>
                        <CardDescription>{description}</CardDescription>
                    </CardHeader>
                    <CardContent className="px-6 pb-6 md:px-8 md:pb-8">{children}</CardContent>
                </Card>

                <p className="text-muted-foreground text-center text-xs">SIMPEL-DESA · Pemerintah Desa</p>
            </main>
        </div>
    );
}
