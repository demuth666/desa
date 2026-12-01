import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface EmptyStateProps {
    title: string;
    description: string;
    action?: ReactNode;
    className?: string;
}

export function EmptyState({ title, description, action, className }: EmptyStateProps) {
    return (
        <div className={cn('flex flex-col items-center gap-5 px-6 py-12 text-center', className)}>
            <svg viewBox="0 0 220 152" className="h-32 w-auto" aria-hidden="true" focusable="false">
                <rect x="50" y="28" width="92" height="112" rx="6" className="fill-card stroke-border" strokeWidth="1.5" />
                <rect x="64" y="16" width="92" height="112" rx="6" className="fill-card stroke-border" strokeWidth="1.5" />
                <path d="M80 40h56M80 56h40M80 72h48M80 88h34" className="stroke-border" strokeWidth="2" strokeLinecap="round" />
                <circle cx="130" cy="106" r="19" className="stroke-accent/45 fill-none" strokeWidth="1.5" />
                <circle cx="130" cy="106" r="14" className="stroke-accent/30 fill-none" strokeWidth="1" strokeDasharray="2 3" />
                <circle cx="130" cy="106" r="2.5" className="fill-accent/50" />
                <path d="M152 40h14M152 50h9" className="stroke-border" strokeWidth="2" strokeLinecap="round" />
            </svg>

            <div className="max-w-md space-y-1.5">
                <h2 className="font-display text-2xl leading-tight font-medium tracking-[-0.01em]">{title}</h2>
                <p className="text-muted-foreground text-sm leading-relaxed">{description}</p>
            </div>

            {action}
        </div>
    );
}
