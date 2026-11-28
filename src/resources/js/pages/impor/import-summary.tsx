import { formatInteger } from '@/lib/format';
import { cn } from '@/lib/utils';

export type SummaryTone = 'valid' | 'invalid' | 'duplicate';

const toneStyles: Record<SummaryTone, { value: string; dot: string }> = {
    valid: {
        value: 'text-selesai-fg',
        dot: 'bg-selesai-dot',
    },
    invalid: {
        value: 'text-terlambat-fg',
        dot: 'bg-terlambat-dot',
    },
    duplicate: {
        value: 'text-hampir-terlambat-fg',
        dot: 'bg-hampir-terlambat-dot',
    },
};

interface SummaryStatProps {
    label: string;
    value: number;
    meta: string;
    tone: SummaryTone;
}

export function SummaryStat({ label, value, meta, tone }: SummaryStatProps) {
    const style = toneStyles[tone];

    return (
        <div className="border-border bg-background rounded-lg border p-4">
            <p className="text-muted-foreground flex items-center gap-1.5 text-xs font-medium">
                <span className={cn('size-1.5 rounded-full', style.dot)} aria-hidden="true" />
                {label}
            </p>
            <p className={cn('font-display mt-2 text-2xl leading-none font-medium tabular-nums', style.value)}>{formatInteger(value)}</p>
            <p className="text-muted-foreground mt-1.5 text-xs leading-relaxed">{meta}</p>
        </div>
    );
}
