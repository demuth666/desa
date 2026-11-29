import { ratingLabel } from '@/components/survey-rating';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTimeWib } from '@/lib/date';
import { formatDecimal } from '@/lib/format';
import { type SurveySummary as SurveySummaryData } from './types';

interface SurveySummaryProps {
    survey: SurveySummaryData;
}

const ratingRows = [
    { key: 'rating_kecepatan', label: 'Kecepatan pelayanan' },
    { key: 'rating_keramahan', label: 'Keramahan petugas' },
    { key: 'rating_kejelasan', label: 'Kejelasan informasi' },
] as const;

export function SurveySummary({ survey }: SurveySummaryProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Survei Anda</CardTitle>
                <CardDescription>
                    {survey.created_at ? `Diisi pada ${formatDateTimeWib(survey.created_at)}.` : 'Terima kasih sudah menilai pelayanan ini.'}
                </CardDescription>
            </CardHeader>

            <CardContent className="space-y-5">
                <div className="bg-primary-soft/70 rounded-md p-4 sm:p-5">
                    <p className="text-muted-foreground text-xs">Skor rata-rata</p>
                    <p className="font-display text-accent-ink mt-1 text-[2rem] leading-none font-medium tracking-[-0.015em] tabular-nums">
                        {formatDecimal(survey.skor_rata, 2)}
                        <span className="text-muted-foreground ml-1.5 font-sans text-sm leading-none font-normal">dari 5</span>
                    </p>
                </div>

                <dl className="divide-border divide-y">
                    {ratingRows.map((row) => (
                        <div key={row.key} className="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                            <dt className="text-sm">{row.label}</dt>
                            <dd className="text-sm font-medium tabular-nums">
                                {survey[row.key]}
                                <span className="text-muted-foreground font-normal"> · {ratingLabel(survey[row.key])}</span>
                            </dd>
                        </div>
                    ))}
                </dl>

                {survey.komentar && (
                    <div className="border-border border-t pt-4">
                        <p className="text-muted-foreground text-xs">Komentar</p>
                        <p className="mt-1 text-sm leading-relaxed">{survey.komentar}</p>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
