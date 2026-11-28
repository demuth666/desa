import { type ReactNode } from 'react';

interface InfoItemProps {
    label: string;
    children: ReactNode;
}

export function InfoItem({ label, children }: InfoItemProps) {
    return (
        <div>
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium break-words">{children}</dd>
        </div>
    );
}
