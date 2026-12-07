import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTimeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { type RequestMessageItem } from '@/pages/permohonan-saya/types';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Send } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface RequestMessagesCardProps {
    messages: RequestMessageItem[];
    postUrl: string | null;
    canSendMessage: boolean;
    placeholder?: string;
}

export function RequestMessagesCard({
    messages,
    postUrl,
    canSendMessage,
    placeholder = 'Tulis pesan atau klarifikasi terkait data dan dokumen permohonan...',
}: RequestMessagesCardProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        pesan: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (!postUrl) {
            return;
        }

        post(postUrl, {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Pesan & catatan revisi</CardTitle>
                <CardDescription>Komunikasi antara petugas bidang desa dan pemohon terkait kesesuaian data serta dokumen.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-5">
                {messages.length === 0 ? (
                    <EmptyState
                        title="Belum ada pesan"
                        description="Pesan revisi atau klarifikasi dari petugas maupun pemohon akan muncul di sini."
                        className="px-4 py-8"
                    />
                ) : (
                    <ul className="space-y-3">
                        {messages.map((message) => (
                            <li
                                key={message.id}
                                className={cn(
                                    'rounded-md border p-4',
                                    message.tipe === 'revisi_diminta'
                                        ? 'border-perlu-revisi-dot/40 bg-perlu-revisi-bg/40'
                                        : message.is_staff
                                          ? 'border-border bg-primary-soft/30'
                                          : 'border-border bg-card',
                                )}
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-foreground text-sm font-semibold">{message.sender_name}</span>
                                        <span className="bg-muted text-muted-foreground rounded-full px-2 py-0.5 text-[11px] font-medium">
                                            {message.sender_role}
                                        </span>
                                        {message.tipe !== 'komentar' && (
                                            <span
                                                className={cn(
                                                    'rounded-full px-2 py-0.5 text-[11px] font-medium',
                                                    message.tipe === 'revisi_diminta'
                                                        ? 'bg-perlu-revisi-bg text-perlu-revisi-fg'
                                                        : message.tipe === 'verifikasi'
                                                          ? 'bg-selesai-bg text-selesai-fg'
                                                          : 'bg-diproses-bg text-diproses-fg',
                                                )}
                                            >
                                                {message.tipe_label}
                                            </span>
                                        )}
                                    </div>
                                    <span className="text-muted-foreground text-xs tabular-nums">{formatDateTimeWib(message.created_at)}</span>
                                </div>
                                <p className="text-foreground mt-2 text-sm leading-relaxed whitespace-pre-line">{message.pesan}</p>
                            </li>
                        ))}
                    </ul>
                )}

                {canSendMessage && postUrl && (
                    <form onSubmit={submit} className="border-border space-y-3 border-t pt-4">
                        <Textarea
                            value={data.pesan}
                            onChange={(event) => setData('pesan', event.target.value)}
                            disabled={processing}
                            maxLength={1000}
                            required
                            aria-label="Tulis pesan"
                            aria-invalid={errors.pesan ? true : undefined}
                            placeholder={placeholder}
                        />
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-muted-foreground text-xs tabular-nums">{data.pesan.length}/1000</span>
                            <Button type="submit" size="sm" disabled={processing || data.pesan.trim() === ''}>
                                {processing ? <LoaderCircle className="size-4 animate-spin" aria-hidden="true" /> : <Send className="size-4" aria-hidden="true" />}
                                Kirim pesan
                            </Button>
                        </div>
                        <InputError message={errors.pesan} />
                    </form>
                )}
            </CardContent>
        </Card>
    );
}
