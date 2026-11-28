import { cn } from '@/lib/utils';
import { Check } from 'lucide-react';

const steps = [
    { number: 1, label: 'Templat' },
    { number: 2, label: 'Unggah' },
    { number: 3, label: 'Pratinjau' },
    { number: 4, label: 'Hasil' },
] as const;

interface ImportStepperProps {
    current: number;
}

export function ImportStepper({ current }: ImportStepperProps) {
    return (
        <nav aria-label="Langkah impor">
            <ol className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                {steps.map((step) => {
                    const isActive = step.number === current;
                    const isDone = step.number < current;

                    return (
                        <li
                            key={step.number}
                            aria-current={isActive ? 'step' : undefined}
                            className={cn(
                                'flex items-center justify-center gap-2 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors sm:justify-start',
                                isActive && 'border-primary bg-primary text-primary-foreground',
                                isDone && 'border-primary/15 bg-primary-soft text-primary',
                                !isActive && !isDone && 'border-border bg-card text-muted-foreground',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-5 items-center justify-center rounded-full text-[11px] tabular-nums',
                                    isActive && 'bg-primary-foreground/15 text-primary-foreground',
                                    isDone && 'bg-primary text-primary-foreground',
                                    !isActive && !isDone && 'bg-muted text-muted-foreground',
                                )}
                                aria-hidden="true"
                            >
                                {isDone ? <Check className="size-3" strokeWidth={2.5} /> : step.number}
                            </span>
                            {step.label}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
