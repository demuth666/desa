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
            <svg viewBox="0 0 220 148" className="h-32 w-auto" aria-hidden="true" focusable="false">
                <circle cx="176" cy="30" r="20" className="fill-accent/50" />
                <path d="M0 132c28-26 52-26 78 0h-78Z" className="fill-primary-soft" />
                <path d="M64 132c22-20 45-20 68 0H64Z" className="fill-primary/10" />
                <rect x="72" y="20" width="84" height="98" rx="16" className="fill-card stroke-border" strokeWidth="2" />
                <rect x="88" y="40" width="52" height="6" rx="3" className="fill-muted" />
                <rect x="88" y="56" width="42" height="6" rx="3" className="fill-muted" />
                <rect x="88" y="72" width="48" height="6" rx="3" className="fill-muted" />
                <path d="M92 98l8 8 16-17" className="stroke-primary" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round" fill="none" />
                <path d="M36 120c8-6 18-6 26 0" className="stroke-border" strokeWidth="3" strokeLinecap="round" fill="none" />
                <circle cx="32" cy="42" r="4" className="fill-primary-soft" />
                <circle cx="48" cy="62" r="3" className="fill-accent/70" />
            </svg>

            <div className="max-w-md space-y-1.5">
                <h2 className="text-lg font-bold">{title}</h2>
                <p className="text-muted-foreground text-sm leading-relaxed">{description}</p>
            </div>

            {action}
        </div>
    );
}
