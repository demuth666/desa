import { Building2, FilePlus2, FileText, Files, LayoutGrid, Table2, Upload, Users, type LucideIcon } from 'lucide-react';

const icons: Record<string, LucideIcon> = {
    'building-2': Building2,
    'file-plus': FilePlus2,
    'file-text': FileText,
    files: Files,
    'layout-grid': LayoutGrid,
    'table-2': Table2,
    upload: Upload,
    users: Users,
};

export function NavIcon({ name, className }: { name: string; className?: string }) {
    const Icon = icons[name];

    if (!Icon) {
        return null;
    }

    return <Icon className={className} strokeWidth={1.5} aria-hidden="true" />;
}
