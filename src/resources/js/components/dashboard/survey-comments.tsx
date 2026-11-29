import { Card } from '@/components/ui/card';
import { formatShortDateTimeWib } from '@/lib/date';
import { formatDecimal, formatInteger } from '@/lib/format';
import type { DashboardSurveyComment } from '@/types/dashboard';

interface SurveyCommentsProps {
    comments: DashboardSurveyComment[];
    surveyCount: number;
}

export function SurveyComments({ comments, surveyCount }: SurveyCommentsProps) {
    return (
        <Card className="min-w-0 p-5">
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                <div className="min-w-0">
                    <h2 className="font-sans text-lg leading-snug font-semibold">Komentar terbaru</h2>
                    <p className="text-muted-foreground mt-1 text-sm">Masukan warga dari survei kepuasan pada periode ini.</p>
                </div>
                <p className="text-muted-foreground text-xs tabular-nums">{formatInteger(surveyCount)} survei terisi</p>
            </div>

            {comments.length === 0 ? (
                <p className="text-muted-foreground border-border mt-5 border-t pt-5 text-sm">
                    {surveyCount === 0 ? 'Belum ada survei pada periode ini.' : 'Belum ada komentar tertulis pada periode ini.'}
                </p>
            ) : (
                <ul className="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    {comments.map((comment) => (
                        <li key={comment.id} className="bg-muted/60 flex flex-col rounded-md p-4">
                            <blockquote className="text-secondary-foreground flex-1 text-sm leading-relaxed">“{comment.komentar}”</blockquote>

                            <div className="mt-4 flex items-end justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-medium">{comment.nama_pemohon}</p>
                                    <p className="text-muted-foreground mt-0.5 truncate text-[11px] tabular-nums">{comment.nomor}</p>
                                </div>
                                <p className="shrink-0 text-xs tabular-nums">
                                    <span className="text-accent-ink font-semibold">{formatDecimal(comment.skor_rata, 2)}</span>
                                    <span className="text-muted-foreground"> / 5</span>
                                </p>
                            </div>

                            <p className="text-muted-foreground mt-2 text-[11px]">
                                {comment.jenis_surat} · {formatShortDateTimeWib(comment.created_at)}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}
