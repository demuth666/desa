import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { DashboardDateLimits, DashboardPeriod } from '@/types/dashboard';
import { useState } from 'react';

const periodButtonClass =
    'focus-visible:ring-ring/25 h-11 flex-1 rounded-full px-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 ease-out focus-visible:ring-[3px] focus-visible:outline-hidden sm:flex-none';

const periods: Array<{ value: DashboardPeriod; label: string }> = [
    { value: 'today', label: 'Hari ini' },
    { value: 'week', label: '7 hari' },
    { value: 'month', label: 'Bulan ini' },
];

interface PeriodFilterProps {
    period: DashboardPeriod;
    customStart: string;
    customEnd: string;
    dateLimits: DashboardDateLimits;
    onPeriodChange: (period: DashboardPeriod) => void;
    onCustomRangeChange: (start: string, end: string) => void;
}

export function PeriodFilter({ period, customStart, customEnd, dateLimits, onPeriodChange, onCustomRangeChange }: PeriodFilterProps) {
    const [open, setOpen] = useState(false);
    const [draftStart, setDraftStart] = useState(customStart);
    const [draftEnd, setDraftEnd] = useState(customEnd);

    const rangeIsValid = draftStart !== '' && draftEnd !== '' && draftStart <= draftEnd;
    const rangeInLimits = rangeIsValid && draftStart >= dateLimits.start && draftEnd <= dateLimits.end;
    const limitsLabel =
        dateLimits.start === dateLimits.end
            ? `Data tersedia untuk ${formatDateWib(dateLimits.start)}.`
            : `Data tersedia dari ${formatDateWib(dateLimits.start)} sampai ${formatDateWib(dateLimits.end)}.`;

    const openDialog = () => {
        setDraftStart(customStart < dateLimits.start ? dateLimits.start : customStart);
        setDraftEnd(customEnd > dateLimits.end ? dateLimits.end : customEnd);
        setOpen(true);
    };

    const applyRange = () => {
        if (!rangeInLimits) {
            return;
        }

        onCustomRangeChange(draftStart, draftEnd);
        setOpen(false);
    };

    return (
        <>
            <div
                className="border-border bg-card shadow-soft flex w-full items-center gap-1 rounded-full border p-1 sm:w-auto"
                role="group"
                aria-label="Filter periode"
            >
                {periods.map((item) => (
                    <button
                        key={item.value}
                        type="button"
                        aria-pressed={period === item.value}
                        onClick={() => onPeriodChange(item.value)}
                        className={cn(
                            periodButtonClass,
                            period === item.value
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        {item.label}
                    </button>
                ))}
                <button
                    type="button"
                    aria-pressed={period === 'custom'}
                    onClick={openDialog}
                    className={cn(
                        periodButtonClass,
                        period === 'custom' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                    )}
                >
                    Rentang
                </button>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Pilih rentang</DialogTitle>
                        <DialogDescription>Tampilkan permohonan yang diterima pada rentang tanggal ini.</DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="dashboard-start">Dari</Label>
                            <Input
                                id="dashboard-start"
                                type="date"
                                min={dateLimits.start}
                                max={dateLimits.end}
                                value={draftStart}
                                onChange={(event) => setDraftStart(event.target.value)}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="dashboard-end">Sampai</Label>
                            <Input
                                id="dashboard-end"
                                type="date"
                                min={dateLimits.start}
                                max={dateLimits.end}
                                value={draftEnd}
                                onChange={(event) => setDraftEnd(event.target.value)}
                            />
                        </div>
                    </div>

                    <p className={cn('text-xs leading-relaxed', rangeInLimits ? 'text-muted-foreground' : 'text-destructive')}>
                        {rangeInLimits ? limitsLabel : 'Pilih tanggal yang berurutan di dalam rentang data yang tersedia.'}
                    </p>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                            Batal
                        </Button>
                        <Button type="button" onClick={applyRange} disabled={!rangeInLimits}>
                            Terapkan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
