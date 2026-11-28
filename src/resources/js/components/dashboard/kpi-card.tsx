import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface KpiCardProps {
    label: string;
    value: string;
    suffix?: string;
    meta: ReactNode;
    tone?: 'default' | 'late';
}

export function KpiCard({ label, value, suffix, meta, tone = 'default' }: KpiCardProps) {
    return (
        <Card className="flex min-h-[132px] flex-col justify-between gap-5 p-5">
            <p className="text-muted-foreground text-xs font-medium">{label}</p>

            <div>
                <p
                    className={cn(
                        'font-display text-[32px] leading-none font-medium tracking-[-0.015em] tabular-nums',
                        tone === 'late' ? 'text-terlambat-fg' : 'text-foreground',
                    )}
                >
                    {value}
                    {suffix && <span className="text-muted-foreground ml-1.5 font-sans text-sm leading-none font-normal">{suffix}</span>}
                </p>
                <p className={cn('mt-2 text-xs leading-relaxed', tone === 'late' ? 'text-terlambat-fg/80' : 'text-muted-foreground')}>{meta}</p>
            </div>
        </Card>
    );
}
