import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { ArrowRight, MessageSquareText } from 'lucide-react';

interface SurveyInvitationProps {
    detailHref?: string;
    onStart?: () => void;
}

export function SurveyInvitation({ detailHref, onStart }: SurveyInvitationProps) {
    return (
        <div className="border-accent/25 bg-accent-soft rounded-lg border p-5 sm:p-6">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-3">
                    <span className="bg-card text-accent-ink flex size-10 shrink-0 items-center justify-center rounded-full">
                        <MessageSquareText className="size-[18px]" aria-hidden="true" />
                    </span>

                    <div className="min-w-0 space-y-1">
                        <p className="text-foreground text-lg leading-snug font-semibold tracking-[-0.01em]">Bagaimana pelayanan kami?</p>
                        <p className="text-muted-foreground max-w-xl text-sm leading-relaxed">
                            Nilai kecepatan pelayanan, keramahan petugas, dan kejelasan informasi. Survei hanya dapat diisi sekali untuk setiap
                            permohonan.
                        </p>
                    </div>
                </div>

                {onStart ? (
                    <Button type="button" onClick={onStart} className="w-full sm:w-auto">
                        Isi survei
                        <ArrowRight className="size-4" aria-hidden="true" />
                    </Button>
                ) : (
                    <Button asChild className="w-full sm:w-auto">
                        <Link href={detailHref ?? '#'}>
                            Isi survei
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                )}
            </div>
        </div>
    );
}
