import InputError from '@/components/input-error';
import { SurveyRating } from '@/components/survey-rating';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { LoaderCircle, Send } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type OwnRequestDetail } from './types';

interface SurveyFormDialogProps {
    request: OwnRequestDetail;
    onClose: () => void;
}

interface SurveyForm {
    rating_kecepatan: number | null;
    rating_keramahan: number | null;
    rating_kejelasan: number | null;
    komentar: string;
    [key: string]: number | string | null;
}

export function SurveyFormDialog({ request, onClose }: SurveyFormDialogProps) {
    const { data, setData, post, processing, errors } = useForm<SurveyForm>({
        rating_kecepatan: null,
        rating_keramahan: null,
        rating_kejelasan: null,
        komentar: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        post(route('permohonan-saya.survey.store', request.id), {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && !processing && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto p-5 sm:p-6">
                <DialogHeader>
                    <DialogTitle>Nilai pelayanan permohonan ini</DialogTitle>
                    <DialogDescription>
                        Penilaian Anda untuk permohonan <strong className="text-foreground font-medium tabular-nums">{request.nomor}</strong> membantu
                        perangkat desa menjaga kualitas layanan. Survei hanya dapat dikirim sekali.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-6">
                    <SurveyRating
                        id="rating_kecepatan"
                        label="Kecepatan pelayanan"
                        description="Seberapa cepat permohonan Anda diselesaikan."
                        value={data.rating_kecepatan}
                        onChange={(value) => setData('rating_kecepatan', value)}
                        error={errors.rating_kecepatan}
                        disabled={processing}
                    />

                    <SurveyRating
                        id="rating_keramahan"
                        label="Keramahan petugas"
                        description="Sikap petugas saat melayani Anda."
                        value={data.rating_keramahan}
                        onChange={(value) => setData('rating_keramahan', value)}
                        error={errors.rating_keramahan}
                        disabled={processing}
                    />

                    <SurveyRating
                        id="rating_kejelasan"
                        label="Kejelasan informasi"
                        description="Kejelasan penjelasan dan informasi yang Anda terima."
                        value={data.rating_kejelasan}
                        onChange={(value) => setData('rating_kejelasan', value)}
                        error={errors.rating_kejelasan}
                        disabled={processing}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="komentar">Komentar (opsional)</Label>
                        <Textarea
                            id="komentar"
                            value={data.komentar}
                            onChange={(event) => setData('komentar', event.target.value)}
                            disabled={processing}
                            maxLength={1000}
                            aria-invalid={errors.komentar ? true : undefined}
                            placeholder="Tulis masukan atau saran untuk pelayanan berikutnya."
                        />
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <p className="text-muted-foreground text-sm leading-relaxed">
                                Komentar membantu perangkat desa memahami pengalaman Anda.
                            </p>
                            <span className="text-muted-foreground text-xs tabular-nums">{data.komentar.length}/1000</span>
                        </div>
                        <InputError message={errors.komentar} />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
                            Kembali
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Send className="size-4" aria-hidden="true" />
                            )}
                            Kirim survei
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
