import { Eye, EyeOff } from 'lucide-react';
import * as React from 'react';

import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type PasswordInputProps = Omit<React.ComponentProps<'input'>, 'type'>;

const PasswordInput = React.forwardRef<HTMLInputElement, PasswordInputProps>(({ className, disabled, tabIndex, ...props }, ref) => {
    const [visible, setVisible] = React.useState(false);

    return (
        <div className="relative">
            <Input
                type={visible ? 'text' : 'password'}
                className={cn('pr-11', className)}
                disabled={disabled}
                tabIndex={tabIndex}
                ref={ref}
                {...props}
            />
            <button
                type="button"
                onMouseDown={(event) => event.preventDefault()}
                onClick={() => setVisible((prev) => !prev)}
                disabled={disabled}
                tabIndex={tabIndex}
                aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                aria-pressed={visible}
                className="text-muted-foreground hover:text-foreground focus-visible:ring-ring/25 focus-visible:outline-hidden absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md transition-colors duration-150 ease-out focus-visible:ring-[3px] disabled:pointer-events-none disabled:opacity-50"
            >
                {visible ? (
                    <EyeOff className="size-[18px]" strokeWidth={1.5} aria-hidden="true" />
                ) : (
                    <Eye className="size-[18px]" strokeWidth={1.5} aria-hidden="true" />
                )}
            </button>
        </div>
    );
});

PasswordInput.displayName = 'PasswordInput';

export { PasswordInput };
