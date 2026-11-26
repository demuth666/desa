import AppLogoIcon from '@/components/app-logo-icon';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Check, Clock3, FileText } from 'lucide-react';

const steps = [
    {
        title: 'Permohonan diajukan',
        description: 'Warga mengisi jenis surat dan keperluan melalui aplikasi.',
        icon: FileText,
        state: 'selesai',
        status: 'diterima',
    },
    {
        title: 'Permohonan diproses',
        description: 'Perangkat desa menangani permohonan sesuai batas waktu layanan.',
        icon: Clock3,
        state: 'aktif',
        status: 'diproses',
    },
    {
        title: 'Permohonan selesai',
        description: 'Warga menerima surat dan dapat mengisi survei kepuasan.',
        icon: Check,
        state: 'menunggu',
        status: 'selesai',
    },
] as const;

export default function Welcome() {
    const { auth, navigation } = usePage<SharedData>().props;

    return (
        <>
            <Head title="SIMPEL-DESA" />
            <div className="bg-background flex min-h-svh flex-col">
                <header className="border-border/70 border-b">
                    <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-4 md:px-6">
                        <Link href={route('home')} className="flex min-w-0 items-center gap-3">
                            <span className="bg-primary text-primary-foreground flex size-9 shrink-0 items-center justify-center rounded-2xl">
                                <AppLogoIcon className="size-5" />
                            </span>
                            <span className="grid min-w-0 text-left leading-tight">
                                <span className="truncate text-sm font-semibold tracking-tight whitespace-nowrap">SIMPEL-DESA</span>
                                <span className="text-muted-foreground hidden truncate text-xs sm:block">Monitoring pelayanan desa</span>
                            </span>
                        </Link>

                        <nav className="flex shrink-0 items-center gap-2">
                            {auth.user ? (
                                <Button asChild>
                                    <Link href={navigation.home}>
                                        Buka aplikasi
                                        <ArrowRight className="size-5" strokeWidth={2} />
                                    </Link>
                                </Button>
                            ) : (
                                <>
                                    <Button variant="ghost" asChild>
                                        <Link href={route('login')}>Masuk</Link>
                                    </Button>
                                    <Button variant="secondary" asChild>
                                        <Link href={route('register')}>
                                            <span className="sm:hidden">Daftar</span>
                                            <span className="hidden sm:inline">Daftar sebagai warga</span>
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="mx-auto grid w-full max-w-6xl flex-1 items-center gap-10 px-4 py-12 md:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:gap-16 lg:py-20">
                    <section className="flex max-w-xl flex-col items-start gap-6">
                        <p className="text-muted-foreground text-sm font-medium">Sistem informasi pelayanan desa</p>
                        <h1 className="text-4xl font-extrabold tracking-tight text-balance sm:text-5xl">
                            Pelayanan surat desa, tercatat dan terukur
                        </h1>
                        <p className="text-muted-foreground max-w-lg text-base leading-relaxed">
                            SIMPEL-DESA membantu perangkat desa memantau waktu pelayanan, jumlah permohonan, dan penyelesaian. Warga dapat mengajukan
                            surat dan mengikuti prosesnya dari satu tempat.
                        </p>
                        <div className="flex flex-wrap items-center gap-3">
                            <Button size="lg" asChild>
                                <Link href={auth.user ? navigation.home : route('login')}>
                                    {auth.user ? 'Buka aplikasi' : 'Masuk ke aplikasi'}
                                    <ArrowRight className="size-5" strokeWidth={2} />
                                </Link>
                            </Button>
                            <span className="text-muted-foreground text-sm">Batas layanan 24–72 jam per jenis surat</span>
                        </div>
                    </section>

                    <section aria-labelledby="alur-permohonan" className="border-border/70 bg-card shadow-soft rounded-lg border p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 id="alur-permohonan" className="text-base font-bold">
                                    Alur permohonan
                                </h2>
                                <p className="text-muted-foreground mt-1 text-sm">Tiga tahap yang dipantau sistem.</p>
                            </div>
                            <span className="bg-primary-soft text-secondary-foreground rounded-full px-3 py-1 text-xs font-bold">24–72 jam</span>
                        </div>

                        <ol className="mt-6 space-y-5">
                            {steps.map((step, index) => (
                                <li key={step.title} className="relative flex gap-4">
                                    {index < steps.length - 1 && (
                                        <span className="bg-border absolute top-10 left-4 h-[calc(100%-8px)] w-px" aria-hidden="true" />
                                    )}
                                    <span
                                        className={
                                            step.state === 'menunggu'
                                                ? 'bg-muted text-muted-foreground relative flex size-8 shrink-0 items-center justify-center rounded-full'
                                                : 'bg-primary text-primary-foreground relative flex size-8 shrink-0 items-center justify-center rounded-full'
                                        }
                                    >
                                        <step.icon className="size-4" strokeWidth={2} aria-hidden="true" />
                                    </span>
                                    <div className="flex flex-1 items-start justify-between gap-3 pt-1">
                                        <div className="space-y-1">
                                            <p className="text-sm font-semibold">{step.title}</p>
                                            <p className="text-muted-foreground text-sm">{step.description}</p>
                                        </div>
                                        <StatusBadge status={step.status} className="mt-0.5 shrink-0" />
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </section>
                </main>

                <footer className="border-border/70 border-t">
                    <div className="text-muted-foreground mx-auto flex w-full max-w-6xl flex-col gap-1 px-4 py-6 text-xs md:flex-row md:items-center md:justify-between md:px-6">
                        <span>SIMPEL-DESA · Pemerintah Desa</span>
                        <span>Waktu layanan dalam WIB</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
