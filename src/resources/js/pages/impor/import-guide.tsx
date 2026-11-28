import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatInteger } from '@/lib/format';
import { FileText } from 'lucide-react';
import { type LetterTypeCode } from './types';

const columns: Array<{ name: string; description: string }> = [
    { name: 'nama_pemohon', description: 'Nama lengkap pemohon.' },
    { name: 'nik_pemohon', description: '16 digit angka.' },
    { name: 'no_hp', description: 'Opsional, maksimal 20 karakter.' },
    { name: 'kode_jenis_surat', description: 'Kode dari daftar jenis surat.' },
    { name: 'diterima_at', description: 'Format YYYY-MM-DD HH:MM:SS, WIB.' },
    { name: 'status', description: 'diterima, diproses, selesai, ditolak, atau dibatalkan.' },
    { name: 'diproses_at', description: 'Opsional. Wajib untuk status diproses; pada status selesai diisi waktu diterima bila kosong.' },
    { name: 'selesai_at', description: 'Wajib untuk status selesai.' },
    { name: 'keterangan', description: 'Opsional, maksimal 1000 karakter.' },
    { name: 'catatan', description: 'Wajib untuk status ditolak.' },
];

interface ImportGuideProps {
    letterTypes: LetterTypeCode[];
    maxRows: number;
}

export function ImportGuide({ letterTypes, maxRows }: ImportGuideProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Panduan format</CardTitle>
                <CardDescription>Samakan kolom dan urutan waktu agar baris lolos pemeriksaan.</CardDescription>
            </CardHeader>

            <CardContent className="space-y-6">
                <section aria-labelledby="import-columns-title" className="space-y-3">
                    <h3 id="import-columns-title" className="text-sm font-semibold">
                        Kolom berkas
                    </h3>
                    <dl className="space-y-2.5">
                        {columns.map((column) => (
                            <div key={column.name} className="space-y-0.5">
                                <dt className="text-foreground text-xs font-semibold">{column.name}</dt>
                                <dd className="text-muted-foreground text-xs leading-relaxed">{column.description}</dd>
                            </div>
                        ))}
                    </dl>
                </section>

                <section aria-labelledby="import-rules-title" className="border-border space-y-3 border-t pt-5">
                    <h3 id="import-rules-title" className="text-sm font-semibold">
                        Aturan impor
                    </h3>
                    <ul className="text-muted-foreground list-disc space-y-2 pl-4 text-xs leading-relaxed">
                        <li>Baris valid tetap masuk walau ada baris lain yang gagal.</li>
                        <li>Waktu harus berurutan: diterima, lalu diproses, lalu selesai.</li>
                        <li>Waktu tidak boleh di masa depan.</li>
                        <li>Kombinasi NIK, jenis surat, dan waktu diterima tidak boleh ganda.</li>
                        <li>Pemisah koma atau titik koma. Maksimal 2 MB dan {formatInteger(maxRows)} baris.</li>
                    </ul>
                </section>

                <section aria-labelledby="import-codes-title" className="border-border space-y-3 border-t pt-5">
                    <h3 id="import-codes-title" className="text-sm font-semibold">
                        Kode jenis surat
                    </h3>

                    {letterTypes.length === 0 ? (
                        <p className="text-muted-foreground text-xs leading-relaxed">
                            Belum ada jenis surat. Hubungi admin agar jenis surat ditambahkan sebelum impor.
                        </p>
                    ) : (
                        <details className="group border-border bg-background/60 rounded-md border">
                            <summary className="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 text-xs font-medium">
                                <FileText className="text-muted-foreground size-3.5" aria-hidden="true" />
                                Lihat {formatInteger(letterTypes.length)} kode
                            </summary>
                            <ul className="border-border max-h-64 space-y-2 overflow-y-auto border-t px-3 py-3">
                                {letterTypes.map((letterType) => (
                                    <li key={letterType.kode} className="space-y-0.5">
                                        <p className="text-xs font-semibold">{letterType.kode}</p>
                                        <p className="text-muted-foreground text-xs leading-snug">{letterType.nama}</p>
                                    </li>
                                ))}
                            </ul>
                        </details>
                    )}
                </section>
            </CardContent>
        </Card>
    );
}
