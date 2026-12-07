import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatFileSize } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Download, ExternalLink, FileText, Image as ImageIcon } from 'lucide-react';

export interface RequestDocumentItem {
    id: number;
    nama_dokumen: string;
    nama_file: string;
    mime_type: string;
    ukuran_byte: number;
    sumber?: string;
    perlu_revisi?: boolean;
    catatan_revisi?: string | null;
    view_url: string;
    download_url: string;
}

interface RequestDocumentsCardProps {
    documents: RequestDocumentItem[];
}

export function RequestDocumentsCard({ documents }: RequestDocumentsCardProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Dokumen persyaratan</CardTitle>
                <CardDescription>Berkas pendukung dari profil maupun unggahan langsung pada permohonan ini.</CardDescription>
            </CardHeader>
            <CardContent>
                {documents.length === 0 ? (
                    <div className="border-border bg-muted/40 text-muted-foreground rounded-md border p-4 text-sm leading-relaxed">
                        Tidak ada dokumen yang diunggah pada permohonan ini.
                    </div>
                ) : (
                    <ul className="divide-border border-border divide-y rounded-md border">
                        {documents.map((document) => {
                            const isImage = document.mime_type.startsWith('image/');

                            return (
                                <li
                                    key={document.id}
                                    className={cn(
                                        'flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between',
                                        document.perlu_revisi && 'bg-perlu-revisi-bg/30',
                                    )}
                                >
                                    <div className="flex min-w-0 items-start gap-3">
                                        <span className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-md">
                                            {isImage ? (
                                                <ImageIcon className="size-4" aria-hidden="true" />
                                            ) : (
                                                <FileText className="size-4" aria-hidden="true" />
                                            )}
                                        </span>
                                        <div className="min-w-0 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-medium">{document.nama_dokumen}</p>
                                                {document.sumber === 'profil' && (
                                                    <span className="bg-primary-soft text-primary rounded-full px-2 py-0.5 text-[11px] font-medium">
                                                        Dari profil
                                                    </span>
                                                )}
                                                {document.perlu_revisi && (
                                                    <span className="bg-perlu-revisi-bg text-perlu-revisi-fg rounded-full px-2 py-0.5 text-[11px] font-medium">
                                                        Perlu revisi
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-muted-foreground truncate text-xs tabular-nums">
                                                {document.nama_file} · {formatFileSize(document.ukuran_byte)}
                                            </p>
                                            {document.perlu_revisi && document.catatan_revisi && (
                                                <p className="text-perlu-revisi-fg text-xs">{document.catatan_revisi}</p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex shrink-0 items-center gap-2">
                                        <Button asChild variant="outline" size="sm" className="h-11 flex-1 sm:h-9 sm:flex-initial">
                                            <a href={document.view_url} target="_blank" rel="noopener noreferrer">
                                                <ExternalLink className="size-4" aria-hidden="true" />
                                                Lihat
                                            </a>
                                        </Button>
                                        <Button asChild variant="secondary" size="sm" className="h-11 flex-1 sm:h-9 sm:flex-initial">
                                            <a href={document.download_url}>
                                                <Download className="size-4" aria-hidden="true" />
                                                Unduh
                                            </a>
                                        </Button>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
