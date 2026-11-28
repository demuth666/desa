import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface PageHeaderProps {
    title: string;
    description?: string;
    eyebrow?: string;
    status?: ReactNode;
    actions?: ReactNode;
    className?: string;
}

export function PageHeader({ title, description, eyebrow, status, actions, className }: PageHeaderProps) {
    return (
        <header className={cn('flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between', className)}>
            <div className="min-w-0 space-y-2">
                {eyebrow && <p className="text-accent-ink text-xs font-medium">{eyebrow}</p>}
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="font-display text-[1.875rem] leading-[1.1] font-medium tracking-[-0.015em] text-balance sm:text-[2rem]">
                        {title}
                    </h1>
                    {status}
                </div>
                {description && <p className="text-muted-foreground max-w-2xl text-sm leading-relaxed">{description}</p>}
            </div>

            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </header>
    );
}
