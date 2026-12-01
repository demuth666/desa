# AGENTS.md

Panduan untuk agen AI yang mengerjakan **SIMPEL-DESA**.

## Proyek

Aplikasi web internal untuk satu pemerintah desa yang memantau kualitas pelayanan administrasi (waktu pelayanan, jumlah permohonan, penyelesaian) dan survei kepuasan warga. Proyek tugas kuliah, hanya dijalankan lokal, tanpa hosting.

gunakan lah skill unslop ketika berhubungan dengan ui

## Dokumen Acuan

Baca sebelum mengerjakan apa pun:

1. `PRD.md`: kebutuhan, aturan bisnis, model data. Ini sumber kebenaran.
2. `TASKS.md`: daftar task berurutan dengan kriteria selesai.
3. `DESIGN.md`: arah visual, token warna, tipografi, komponen, tata letak, dan nada bahasa. Wajib diikuti untuk semua halaman.

Jika ada konflik antara kode, dokumen ini, dan PRD, PRD yang menang. Jika PRD belum menjawab sesuatu, tanyakan ke pengguna, jangan menebak untuk hal yang mengubah aturan bisnis.

## Stack

- Laravel 12, PHP 8.3+
- Inertia.js + React + TypeScript (starter kit React Laravel 12). Blade hanya untuk root template.
- Tailwind CSS, shadcn/ui, Recharts
- PostgreSQL 16 (boleh MySQL, jadi jangan pakai SQL khusus vendor)
- maatwebsite/excel untuk ekspor dan impor
- Pest untuk testing
- Queue sinkron, tanpa worker

## Perintah

Sesuaikan dengan skrip yang tersedia di proyek.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
composer run dev            # server + vite
php artisan test            # seluruh test
./vendor/bin/pint           # format PHP
npm run build               # pastikan build frontend lolos
```

## Cara Bekerja

1. Ambil **satu task** dari `TASKS.md` sesuai urutan dan dependensi. Jangan melompat atau menggabungkan banyak task.
2. Baca bagian PRD yang relevan dengan task itu.
3. Implementasikan, tulis Pest test, jalankan `php artisan test` dan `./vendor/bin/pint`.
4. Pastikan kriteria "Selesai bila" terpenuhi, lalu centang task di `TASKS.md`.
5. Laporkan singkat: apa yang dibuat, file utama yang berubah, hasil test, dan asumsi yang diambil.

## Konvensi Kode

- `declare(strict_types=1);` di file PHP baru. TypeScript tanpa `any`.
- Controller tipis. Logika bisnis ada di `app/Actions` atau `app/Services`. Perhitungan indikator hanya di `MetricsService`, jangan diduplikasi di controller, ekspor, atau frontend.
- Validasi lewat Form Request. Otorisasi lewat Policy dan middleware peran, bukan pengecekan manual di view.
- Status, peran, dan sumber permohonan memakai PHP backed enum.
- Halaman React di `resources/js/pages`, komponen bersama di `resources/js/components`. Gunakan komponen shadcn/ui yang sudah ada sebelum membuat yang baru.
- Query agregat memakai query terkelompok. Hindari N+1 (pakai `with()` dan `withCount()`).
- Nama tabel, kolom, dan enum memakai Bahasa Indonesia sesuai PRD bagian 6 (contoh: `permohonan`, `diterima_at`). Nama class dan method memakai Bahasa Inggris.
- Tampilan mengikuti `DESIGN.md`: pakai token warna dan variabel CSS (jangan menulis hex langsung di komponen), Fraunces untuk judul dan Public Sans untuk antarmuka, tombol pil, kartu radius 20 px, badge status dengan label teks, hanya mode terang. Halaman welcome memakai arah Navy Arsip di `DESIGN.md` bagian 1.1. Jangan memakai logo, ilustrasi, atau teks dari Ko-fi maupun Plant22.
- Seluruh teks antarmuka, pesan validasi, dan label memakai Bahasa Indonesia. Waktu ditampilkan dalam WIB dengan format tanggal Indonesia.

## Aturan Bisnis yang Tidak Boleh Dilanggar

- `due_at = diterima_at + sla_jam` dihitung dan disimpan saat permohonan dibuat. Mengubah SLA tidak mengubah permohonan lama.
- Transisi status hanya: diterima → diproses → selesai; diterima/diproses → ditolak (catatan wajib); diterima → dibatalkan. Status akhir tidak bisa diubah.
- **Terlambat bukan status tersimpan.** Hitung dari `due_at` (belum selesai dan lewat batas, atau selesai setelah batas).
- Setiap perubahan status menulis baris ke `permohonan_status_logs`.
- Ditolak dan dibatalkan tidak masuk indikator durasi dan keterlambatan.
- Warga hanya boleh melihat dan membatalkan permohonan miliknya, dan mengisi survei sekali untuk permohonan miliknya yang selesai.
- Jenis surat yang sudah dipakai tidak boleh dihapus, hanya dinonaktifkan.
- NIK tersamar di tabel daftar, lengkap hanya di halaman detail untuk admin dan perangkat desa.

## Batasan

- Jangan menambah fitur di luar PRD. Di luar cakupan: hosting, notifikasi WhatsApp/email, tanda tangan digital, unggah lampiran, kalender hari libur, integrasi API, multi-desa.
- Jangan mengganti keputusan stack tanpa persetujuan pengguna.
- Jangan memakai data pribadi nyata di seeder, factory, atau test. Semua data fiktif.
- Jangan mengubah atau menghapus migrasi yang sudah dijalankan pengguna. Buat migrasi baru.
- Jangan menghapus atau melonggarkan test agar lolos. Perbaiki penyebabnya.
- Jangan mengomit `.env`, kunci, atau file kredensial.

## Definisi Selesai

- Kriteria task di `TASKS.md` terpenuhi.
- `php artisan test` hijau dan `./vendor/bin/pint` bersih.
- `npm run build` berhasil jika ada perubahan frontend.
- Tampilan diperiksa di lebar mobile dan desktop untuk halaman baru dan sesuai daftar periksa di `DESIGN.md` bagian 9.
- Teks antarmuka berbahasa Indonesia dan tidak ada data kosong yang tampil rusak.
