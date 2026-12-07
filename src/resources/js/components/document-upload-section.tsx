import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatFileSize } from '@/lib/format';
import { cn } from '@/lib/utils';
import { CheckCircle2, FileText, Image as ImageIcon, Upload, X } from 'lucide-react';

interface DocumentUploadSectionProps {
    requirements: string[] | undefined;
    files: Record<string, File | null>;
    onChangeFile: (index: number, file: File | null) => void;
    errors: Record<string, string | undefined>;
    required: boolean;
    disabled?: boolean;
    profileMatchedIndices?: Record<number, string>;
}

const ACCEPTED_MIME_TYPES = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';

export function DocumentUploadSection({
    requirements,
    files,
    onChangeFile,
    errors,
    required,
    disabled = false,
    profileMatchedIndices = {},
}: DocumentUploadSectionProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Dokumen persyaratan</CardTitle>
                <CardDescription>
                    {required
                        ? 'Unggah berkas persyaratan dalam format PDF, JPG, JPEG, atau PNG (maksimal 2 MB per berkas). Berkas yang sudah tersimpan di profil terlampir otomatis.'
                        : 'Unggah hasil pindai berkas persyaratan jika tersedia (format PDF, JPG, JPEG, atau PNG, maksimal 2 MB per berkas). Boleh dikosongkan bila berkas fisik langsung diperiksa di tempat.'}
                </CardDescription>
            </CardHeader>

            <CardContent className="space-y-4">
                {requirements === undefined ? (
                    <div className="border-border bg-muted/40 text-muted-foreground rounded-md border p-4 text-sm leading-relaxed">
                        Pilih jenis surat terlebih dahulu untuk melihat daftar dokumen yang perlu diunggah.
                    </div>
                ) : requirements.length === 0 ? (
                    <div className="border-border bg-muted/40 text-muted-foreground rounded-md border p-4 text-sm leading-relaxed">
                        Jenis surat ini tidak memerlukan dokumen persyaratan tambahan.
                    </div>
                ) : (
                    <div className="space-y-3">
                        {requirements.map((label, index) => {
                            const selectedFile = files[index] ?? null;
                            const profileLabel = profileMatchedIndices[index];
                            const isSatisfiedByProfile = Boolean(profileLabel) && !selectedFile;
                            const fieldError = errors[`dokumen.${index}`];
                            const inputId = `dokumen-${index}`;
                            const isImage = selectedFile?.type.startsWith('image/') ?? false;

                            return (
                                <div key={`${index}-${label}`} className="space-y-1.5">
                                    <div
                                        className={cn(
                                            'border-border bg-background/60 flex flex-col gap-3 rounded-md border p-4 transition-colors duration-150 sm:flex-row sm:items-center sm:justify-between',
                                            fieldError && 'border-destructive/60',
                                        )}
                                    >
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-baseline gap-2">
                                                <label htmlFor={inputId} className="text-foreground text-sm font-medium">
                                                    {label}
                                                </label>
                                                {isSatisfiedByProfile ? (
                                                    <span className="bg-selesai-bg text-selesai-fg inline-flex h-5 items-center gap-1 rounded-full px-2 text-[11px] font-medium">
                                                        <CheckCircle2 className="size-3" aria-hidden="true" />
                                                        Dari profil ({profileLabel})
                                                    </span>
                                                ) : (
                                                    <span className={cn('text-xs font-medium', required ? 'text-accent-ink' : 'text-muted-foreground')}>
                                                        {required ? 'Wajib' : 'Opsional'}
                                                    </span>
                                                )}
                                            </div>

                                            {selectedFile ? (
                                                <div className="text-muted-foreground flex items-center gap-2 text-xs">
                                                    {isImage ? (
                                                        <ImageIcon className="size-4 shrink-0" aria-hidden="true" />
                                                    ) : (
                                                        <FileText className="size-4 shrink-0" aria-hidden="true" />
                                                    )}
                                                    <span className="text-foreground truncate font-medium">{selectedFile.name}</span>
                                                    <span className="shrink-0 tabular-nums">({formatFileSize(selectedFile.size)})</span>
                                                </div>
                                            ) : isSatisfiedByProfile ? (
                                                <p className="text-muted-foreground text-xs">
                                                    Berkas profil akan dilampirkan otomatis. Pilih berkas lain bila ingin mengganti khusus untuk surat ini.
                                                </p>
                                            ) : (
                                                <p className="text-muted-foreground text-xs">PDF, JPG, JPEG, atau PNG · Maks. 2 MB</p>
                                            )}
                                        </div>

                                        <div className="flex shrink-0 items-center gap-2">
                                            <input
                                                id={inputId}
                                                type="file"
                                                accept={ACCEPTED_MIME_TYPES}
                                                disabled={disabled}
                                                aria-invalid={fieldError ? true : undefined}
                                                className="sr-only"
                                                onChange={(event) => {
                                                    const file = event.target.files?.[0] ?? null;
                                                    onChangeFile(index, file);
                                                    event.target.value = '';
                                                }}
                                            />
                                            <Button
                                                asChild
                                                type="button"
                                                variant={selectedFile || isSatisfiedByProfile ? 'outline' : 'secondary'}
                                                size="sm"
                                                className={cn('h-11 sm:h-9', disabled && 'pointer-events-none opacity-50')}
                                            >
                                                <label htmlFor={inputId} className="cursor-pointer">
                                                    <Upload className="size-4" aria-hidden="true" />
                                                    {selectedFile || isSatisfiedByProfile ? 'Ganti berkas' : 'Pilih berkas'}
                                                </label>
                                            </Button>

                                            {selectedFile && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => onChangeFile(index, null)}
                                                    disabled={disabled}
                                                    aria-label={`Hapus berkas ${label}`}
                                                    className="text-muted-foreground hover:bg-terlambat-bg hover:text-terlambat-fg h-11 w-11 sm:h-9 sm:w-9"
                                                >
                                                    <X className="size-4" aria-hidden="true" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                    <InputError message={fieldError} />
                                </div>
                            );
                        })}
                    </div>
                )}

                <InputError message={errors.dokumen} />
            </CardContent>
        </Card>
    );
}
