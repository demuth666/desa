import { cn } from '@/lib/utils';
import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon({ className, ...props }: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img src="/logo.png" alt="" width={500} height={500} draggable={false} className={cn('object-contain select-none', className)} {...props} />
    );
}
