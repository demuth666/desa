import { cn } from '@/lib/utils';

const sizes = {
    sm: {
        frame: 'size-16',
        inner: 'inset-1',
        top: 'text-[6px] tracking-[0.22em]',
        center: 'text-lg',
        bottom: 'text-[6px] tracking-[0.16em]',
    },
    md: {
        frame: 'size-20',
        inner: 'inset-1.5',
        top: 'text-[7px] tracking-[0.22em]',
        center: 'text-2xl',
        bottom: 'text-[7px] tracking-[0.16em]',
    },
    lg: {
        frame: 'size-28',
        inner: 'inset-2',
        top: 'text-[9px] tracking-[0.24em]',
        center: 'text-4xl',
        bottom: 'text-[9px] tracking-[0.18em]',
    },
} as const;

interface SealStampProps {
    className?: string;
    size?: keyof typeof sizes;
    tone?: 'default' | 'onNavy';
}

export function SealStamp({ className, size = 'md', tone = 'default' }: SealStampProps) {
    const scale = sizes[size];

    return (
        <span
            aria-hidden="true"
            className={cn(
                'pointer-events-none relative flex -rotate-6 items-center justify-center rounded-full border border-current/45 select-none',
                tone === 'onNavy' ? 'text-accent-soft' : 'text-accent',
                scale.frame,
                className,
            )}
        >
            <span className={cn('absolute rounded-full border border-dashed border-current/35', scale.inner)} />
            <span className="flex flex-col items-center leading-none">
                <span className={cn('font-semibold', scale.top)}>SIMPEL</span>
                <span className={cn('font-display font-medium', scale.center)}>SD</span>
                <span className={cn('font-semibold', scale.bottom)}>DESA</span>
            </span>
        </span>
    );
}
