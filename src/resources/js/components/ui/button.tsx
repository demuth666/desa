import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';

import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full text-sm font-semibold ring-offset-background transition-[color,background-color,border-color,transform] duration-150 ease-out focus-visible:outline-hidden focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:ring-offset-2 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.12)] hover:bg-primary-hover',
                destructive: 'bg-destructive text-destructive-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.12)] hover:bg-destructive/90',
                outline: 'border border-border bg-card text-foreground hover:bg-muted',
                secondary: 'bg-secondary text-secondary-foreground hover:bg-muted',
                ghost: 'text-foreground hover:bg-muted hover:text-foreground',
                link: 'text-primary underline-offset-4 hover:text-primary-hover hover:underline',
            },
            size: {
                default: 'h-11 px-5 py-2',
                sm: 'h-9 px-4',
                lg: 'h-12 px-7 text-base',
                icon: 'size-11',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(({ className, variant, size, asChild = false, ...props }, ref) => {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant, size, className }))} ref={ref} {...props} />;
});
Button.displayName = 'Button';

export { Button, buttonVariants };
