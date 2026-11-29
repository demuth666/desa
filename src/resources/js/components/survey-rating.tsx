import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';
import { Check } from 'lucide-react';

const ratingOptions = [
    { value: 1, label: 'Sangat kurang' },
    { value: 2, label: 'Kurang' },
    { value: 3, label: 'Cukup' },
    { value: 4, label: 'Baik' },
    { value: 5, label: 'Sangat baik' },
] as const;

export function ratingLabel(value: number): string {
    return ratingOptions.find((option) => option.value === value)?.label ?? '-';
}

interface SurveyRatingProps {
    id: string;
    label: string;
    description?: string;
    value: number | null;
    onChange: (value: number) => void;
    error?: string;
    disabled?: boolean;
}

export function SurveyRating({ id, label, description, value, onChange, error, disabled = false }: SurveyRatingProps) {
    const descriptionId = description ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;
    const describedBy = [descriptionId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <fieldset className="grid gap-3" aria-describedby={describedBy}>
            <legend className="text-sm font-medium">
                {label}
                <span className="text-destructive" aria-hidden="true">
                    {' '}
                    *
                </span>
            </legend>

            {description && (
                <p id={descriptionId} className="text-muted-foreground text-sm leading-relaxed">
                    {description}
                </p>
            )}

            <div className="grid grid-cols-5 gap-1 sm:gap-2">
                {ratingOptions.map((option) => {
                    const selected = value === option.value;

                    return (
                        <label
                            key={option.value}
                            className={cn(
                                'focus-within:ring-ring/25 focus-within:ring-offset-background relative flex min-h-16 cursor-pointer flex-col items-center justify-center gap-1 rounded-md border px-1 py-2 text-center transition-colors duration-150 ease-out focus-within:ring-[3px] focus-within:ring-offset-2',
                                selected
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-input bg-card text-foreground hover:bg-muted',
                                disabled && 'pointer-events-none opacity-50',
                            )}
                        >
                            <input
                                type="radio"
                                name={id}
                                value={option.value}
                                checked={selected}
                                onChange={() => onChange(option.value)}
                                disabled={disabled}
                                aria-required="true"
                                aria-invalid={error ? true : undefined}
                                aria-describedby={describedBy}
                                className="sr-only"
                            />
                            {selected && <Check className="text-primary-foreground/70 absolute top-1.5 right-1.5 size-3" aria-hidden="true" />}
                            <span className="text-base leading-none font-semibold tabular-nums">{option.value}</span>
                            <span className={cn('text-xs leading-tight', selected ? 'text-primary-foreground/85' : 'text-muted-foreground')}>
                                {option.label}
                            </span>
                        </label>
                    );
                })}
            </div>

            <InputError id={errorId} message={error} />
        </fieldset>
    );
}
