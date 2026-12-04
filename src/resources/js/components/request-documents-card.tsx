import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatFileSize } from '@/lib/format';
import { Download, ExternalLink, FileText, Image as ImageIcon } from 'lucide-react';

export interface RequestDocumentItem {
    id: number;
    nama_dokumen: string;
    nama_file: string;
    mime_type: string;
    ukuran_byte: number;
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
                <CardDescription>Berkas pendukung yang dilampirkan saat permohonan diajukan.</CardDescription>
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
                                <li key={document.id} className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex min-w-0 items-start gap-3">
                                        <span className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-md">
                                            {isImage ? (
                                                <ImageIcon className="size-4" aria-hidden="true" />
                                            ) : (
                                                <FileText className="size-4" aria-hidden="true" />
                                            )}
                                        </span>
                                        <div className="min-w-0 space-y-0.5">
                                            <p className="text-sm font-medium">{document.nama_dokumen}</p>
                                            <p className="text-muted-foreground truncate text-xs tabular-nums">
                                                {document.nama_file} · {formatFileSize(document.ukuran_byte)}
                                            </p>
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
