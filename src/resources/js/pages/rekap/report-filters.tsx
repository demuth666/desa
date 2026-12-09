import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { type SharedData, type VillageOption } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { CircleAlert, LoaderCircle, RotateCcw, Search } from 'lucide-react';
import { useEffect, useState, type FormEventHandler } from 'react';
import {
    hasReportFilters,
    type FilterOption,
    type LatenessFilterValue,
    type LetterTypeFilterOption,
    type OfficerFilterOption,
    type ReportFilters,
} from './types';

const ALL_OPTION = 'all';

const periods: Array<{ value: ReportFilters['periode']; label: string }> = [
    { value: 'today', label: 'Hari ini' },
    { value: 'week', label: '7 hari' },
    { value: 'month', label: 'Bulan ini' },
    { value: 'custom', label: 'Rentang' },
];

interface ReportFiltersProps {
    filters: ReportFilters;
    canFilterVillage?: boolean;
    villages?: VillageOption[];
    letterTypes: LetterTypeFilterOption[];
    statuses: FilterOption[];
    officers: OfficerFilterOption[];
    latenessOptions: FilterOption<LatenessFilterValue>[];
}

export function resetReportFilters(): void {
    router.get(
        route('rekap.index'),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

export function ReportFilterBar({
    filters,
    canFilterVillage = false,
    villages = [],
    letterTypes,
    statuses,
    officers,
    latenessOptions,
}: ReportFiltersProps) {
    const [draft, setDraft] = useState<ReportFilters>({ ...filters, desa_id: filters.desa_id ?? '' });
    const [processing, setProcessing] = useState(false);
    const { errors } = usePage<SharedData & { errors: Record<string, string> }>().props;

    useEffect(() => {
        setDraft({ ...filters, desa_id: filters.desa_id ?? '' });
    }, [filters]);

    const isCustom = draft.periode === 'custom';
    const customRangeMissing = isCustom && (draft.start === '' || draft.end === '');
    const customRangeReversed = isCustom && draft.start !== '' && draft.end !== '' && draft.start > draft.end;
    const customRangeInvalid = customRangeMissing || customRangeReversed;
    const hasFilters = hasReportFilters(filters);
    const serverError =
        errors.periode ??
        errors.start ??
        errors.end ??
        errors.q ??
        errors.jenis_surat_id ??
        errors.status ??
        errors.petugas_id ??
        errors.keterlambatan ??
        errors.desa_id;

    const villageOptions: FilterOption[] = villages.map((village) => ({
        value: String(village.id),
        label: village.is_active === false ? `${village.nama} (nonaktif)` : village.nama,
    }));

    const letterTypeOptions: FilterOption[] = letterTypes.map((letterType) => ({
        value: String(letterType.id),
        label: letterType.is_active ? letterType.nama : `${letterType.nama} (nonaktif)`,
    }));

    const officerOptions: FilterOption[] = officers.map((officer) => ({
        value: String(officer.id),
        label: officer.is_active ? officer.name : `${officer.name} (nonaktif)`,
    }));

    const applyFilters: FormEventHandler = (event) => {
        event.preventDefault();

        if (customRangeInvalid) {
            return;
        }

        const params: Record<string, string> = { periode: draft.periode };

        if (draft.q.trim() !== '') {
            params.q = draft.q.trim();
        }

        if (isCustom) {
            params.start = draft.start;
            params.end = draft.end;
        }

        if (draft.jenis_surat_id !== '') {
            params.jenis_surat_id = draft.jenis_surat_id;
        }

        if (draft.status !== '') {
            params.status = draft.status;
        }

        if (draft.petugas_id !== '') {
            params.petugas_id = draft.petugas_id;
        }

        if (draft.keterlambatan !== '') {
            params.keterlambatan = draft.keterlambatan;
        }

        if (canFilterVillage && (draft.desa_id ?? '') !== '') {
            params.desa_id = draft.desa_id ?? '';
        }

        router.get(route('rekap.index'), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <Card className="p-4 sm:p-5">
            <form onSubmit={applyFilters} className="space-y-4" aria-busy={processing}>
                <div className="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div className="grid min-w-0 gap-1.5">
                        <Label>Periode laporan</Label>
                        <div
                            className="border-border bg-muted/40 flex w-full items-center gap-1 rounded-full border p-1 sm:w-auto"
                            role="group"
                            aria-label="Filter periode laporan"
                        >
                            {periods.map((item) => (
                                <button
                                    key={item.value}
                                    type="button"
                                    aria-pressed={draft.periode === item.value}
                                    onClick={() => setDraft((current) => ({ ...current, periode: item.value }))}
                                    className={cn(
                                        'focus-visible:ring-ring/25 h-11 flex-1 rounded-full px-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 ease-out focus-visible:ring-[3px] focus-visible:outline-hidden sm:flex-none',
                                        draft.periode === item.value
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-muted-foreground hover:bg-card hover:text-foreground',
                                    )}
                                >
                                    {item.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="grid w-full min-w-0 gap-1.5 xl:max-w-md">
                        <Label htmlFor="report-q">Cari permohonan</Label>
                        <div className="relative">
                            <Search
                                className="text-muted-foreground pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2"
                                aria-hidden="true"
                            />
                            <Input
                                id="report-q"
                                value={draft.q}
                                onChange={(event) => setDraft((current) => ({ ...current, q: event.target.value }))}
                                placeholder="Nomor atau nama pemohon"
                                className="pl-10"
                            />
                        </div>
                    </div>
                </div>

                {isCustom && (
                    <div className="grid gap-3 sm:grid-cols-2 lg:max-w-xl">
                        <div className="grid gap-1.5">
                            <Label htmlFor="report-start">Dari tanggal</Label>
                            <Input
                                id="report-start"
                                type="date"
                                value={draft.start}
                                onChange={(event) => setDraft((current) => ({ ...current, start: event.target.value }))}
                                aria-invalid={customRangeMissing || customRangeReversed}
                                aria-describedby={customRangeInvalid ? 'report-range-error' : undefined}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="report-end">Sampai tanggal</Label>
                            <Input
                                id="report-end"
                                type="date"
                                value={draft.end}
                                onChange={(event) => setDraft((current) => ({ ...current, end: event.target.value }))}
                                aria-invalid={customRangeMissing || customRangeReversed}
                                aria-describedby={customRangeInvalid ? 'report-range-error' : undefined}
                            />
                        </div>
                        {customRangeInvalid && (
                            <p
                                id="report-range-error"
                                role="alert"
                                className="text-destructive flex items-start gap-1.5 text-xs leading-relaxed sm:col-span-2"
                            >
                                <CircleAlert className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                <span>Isi tanggal awal dan akhir, lalu pastikan tanggal akhir tidak sebelum tanggal awal.</span>
                            </p>
                        )}
                    </div>
                )}

                {serverError && (
                    <div
                        role="alert"
                        className="border-destructive/30 bg-destructive/5 text-destructive flex items-start gap-2 rounded-md border px-3 py-2 text-xs leading-relaxed"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <span>{serverError}</span>
                    </div>
                )}

                <div
                    className={cn(
                        'grid gap-3 sm:grid-cols-2 xl:items-end',
                        canFilterVillage && villageOptions.length > 0
                            ? 'xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]'
                            : 'xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]',
                    )}
                >
                    {canFilterVillage && villageOptions.length > 0 && (
                        <FilterSelect
                            id="report-village"
                            label="Desa"
                            value={draft.desa_id ?? ''}
                            placeholder="Semua desa"
                            options={villageOptions}
                            onChange={(value) => setDraft((current) => ({ ...current, desa_id: value }))}
                        />
                    )}

                    <FilterSelect
                        id="report-status"
                        label="Status"
                        value={draft.status}
                        placeholder="Semua status"
                        options={statuses}
                        onChange={(value) => setDraft((current) => ({ ...current, status: value }))}
                    />

                    <FilterSelect
                        id="report-letter-type"
                        label="Jenis surat"
                        value={draft.jenis_surat_id}
                        placeholder="Semua jenis surat"
                        options={letterTypeOptions}
                        onChange={(value) => setDraft((current) => ({ ...current, jenis_surat_id: value }))}
                    />

                    <FilterSelect
                        id="report-officer"
                        label="Petugas"
                        value={draft.petugas_id}
                        placeholder="Semua petugas"
                        options={officerOptions}
                        onChange={(value) => setDraft((current) => ({ ...current, petugas_id: value }))}
                    />

                    <FilterSelect
                        id="report-lateness"
                        label="Keterlambatan"
                        value={draft.keterlambatan}
                        placeholder="Semua keterlambatan"
                        options={latenessOptions}
                        onChange={(value) => setDraft((current) => ({ ...current, keterlambatan: value }))}
                    />

                    <div className="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-1 xl:justify-end">
                        <Button type="submit" className="w-full sm:w-auto" disabled={customRangeInvalid || processing}>
                            {processing ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Search className="size-4" aria-hidden="true" />
                            )}
                            {processing ? 'Memuat' : 'Terapkan'}
                        </Button>
                        {hasFilters && (
                            <Button type="button" variant="ghost" onClick={resetReportFilters} className="w-full sm:w-auto">
                                <RotateCcw className="size-4" aria-hidden="true" />
                                Atur ulang
                            </Button>
                        )}
                    </div>
                </div>

                {draft.keterlambatan === 'tepat_waktu' && (
                    <p className="text-muted-foreground text-xs leading-relaxed">
                        Tepat waktu mengikuti rumus ketepatan waktu: hanya permohonan selesai yang tidak melewati batas waktu. Permohonan ditolak dan
                        dibatalkan tidak termasuk.
                    </p>
                )}
            </form>
        </Card>
    );
}

interface FilterSelectProps {
    id: string;
    label: string;
    value: string;
    placeholder: string;
    options: FilterOption[];
    onChange: (value: string) => void;
}

function FilterSelect({ id, label, value, placeholder, options, onChange }: FilterSelectProps) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value || ALL_OPTION} onValueChange={(selected) => onChange(selected === ALL_OPTION ? '' : selected)}>
                <SelectTrigger id={id}>
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value={ALL_OPTION}>{placeholder}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
