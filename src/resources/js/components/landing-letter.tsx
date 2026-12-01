import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

const rows = [
    { label: 'Pemohon', value: 'Sari Wulandari' },
    { label: 'Diajukan', value: '26 Nov 2026, 08.14 WIB' },
    { label: 'Batas waktu', value: '27 Nov 2026, 08.14 WIB' },
];

interface LandingLetterPreviewProps {
    className?: string;
}

export function LandingLetterPreview({ className }: LandingLetterPreviewProps) {
    return (
        <article
            aria-hidden="true"
            className={cn('bg-landing-paper ring-landing-soft/70 shadow-letter relative rounded-[6px] p-5 pb-32 ring-1 sm:p-6 sm:pb-36', className)}
        >
            <div className="flex items-center gap-2.5">
                <span className="flex size-10 shrink-0 items-center justify-center">
                    <AppLogoIcon className="size-10" />
                </span>
                <div className="min-w-0 leading-tight">
                    <p className="truncate text-[13px] font-semibold">Pemerintah Desa</p>
                    <p className="text-landing-deep mt-0.5 truncate text-[11px]">Pelayanan surat</p>
                </div>
            </div>

            <div className="border-landing-soft/60 mt-4 flex flex-col gap-1 border-y py-2 text-[11px] min-[360px]:flex-row min-[360px]:items-center min-[360px]:justify-between min-[360px]:gap-3">
                <span className="text-landing-deep">Nomor permohonan</span>
                <span className="font-medium tabular-nums">SD-20261126-0042</span>
            </div>

            <div className="mt-4">
                <p className="text-landing-deep text-[11px] font-medium">Jenis surat</p>
                <h3 className="font-display mt-1.5 text-[26px] leading-[1.1] font-medium tracking-[-0.01em]">Keterangan domisili</h3>
            </div>

            <dl className="border-landing-soft/60 mt-5 border-t text-[12px]">
                {rows.map((row) => (
                    <div
                        key={row.label}
                        className="border-landing-soft/60 flex items-baseline justify-between gap-3 border-b py-2.5 max-[359px]:flex-col max-[359px]:items-start max-[359px]:gap-0.5"
                    >
                        <dt className="text-landing-deep shrink-0 text-[11px]">{row.label}</dt>
                        <dd className="text-right font-medium tabular-nums max-[359px]:text-left">{row.value}</dd>
                    </div>
                ))}
            </dl>

            <div className="mt-4 flex items-center justify-between gap-3">
                <span className="text-landing-deep text-[11px]">Status permohonan</span>
                <span className="bg-landing-soft/50 text-landing-deep inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium whitespace-nowrap">
                    <span className="bg-landing-accent size-1.5 rounded-full" aria-hidden="true" />
                    Diproses
                </span>
            </div>

            <p className="text-landing-deep absolute bottom-6 left-6 hidden max-w-[170px] text-[11px] leading-relaxed sm:block">
                Simpan nomor permohonan untuk memantau status.
            </p>

            <div className="border-landing-accent text-landing-deep absolute right-4 bottom-4 flex size-[100px] -rotate-6 items-center justify-center rounded-full border-2 sm:right-5 sm:bottom-5">
                <div className="border-landing-accent/70 flex size-[84px] flex-col items-center justify-center rounded-full border border-dashed leading-none">
                    <span className="text-[9px] font-semibold tracking-[0.1em]">SIMPEL-DESA</span>
                    <span className="font-display mt-1 text-[17px] leading-none">26 NOV</span>
                    <span className="mt-0.5 text-[9px] font-semibold tracking-[0.06em]">2026</span>
                    <span className="mt-1 text-[9px] font-semibold tracking-[0.12em]">TERCATAT</span>
                </div>
            </div>
        </article>
    );
}
