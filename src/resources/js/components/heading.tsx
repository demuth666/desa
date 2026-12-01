export default function Heading({ title, description }: { title: string; description?: string }) {
    return (
        <div className="mb-8 space-y-1">
            <h2 className="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em]">{title}</h2>
            {description && <p className="text-muted-foreground text-sm">{description}</p>}
        </div>
    );
}
