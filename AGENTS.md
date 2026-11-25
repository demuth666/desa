# AGENTS.md

Panduan untuk agen AI yang mengerjakan **SIMPEL-DESA**.

## Proyek

Aplikasi web internal untuk satu pemerintah desa yang memantau kualitas pelayanan administrasi (waktu pelayanan, jumlah permohonan, penyelesaian) dan survei kepuasan warga. Proyek tugas kuliah, hanya dijalankan lokal, tanpa hosting.

Struktur: kode Laravel ada di `src/`, sedangkan `docs/`, `Dockerfile`, `docker-compose.yml`, dan README ada di root. Semua perintah dijalankan dari root lewat Docker.

## Dokumen Acuan

Baca sebelum mengerjakan apa pun:

1. `docs/PRD.md`: kebutuhan, aturan bisnis, model data. Ini sumber kebenaran.
2. `docs/TASKS.md`: daftar task berurutan dengan kriteria selesai.

Jika ada konflik antara kode, dokumen ini, dan PRD, PRD yang menang. Jika PRD belum menjawab sesuatu, tanyakan ke pengguna, jangan menebak untuk hal yang mengubah aturan bisnis.

## Stack

- Laravel 12, PHP 8.3+
- Inertia.js + React + TypeScript (starter kit React Laravel 12). Blade hanya untuk root template.
- Tailwind CSS, shadcn/ui, Recharts
- PostgreSQL 16 (boleh MySQL, jadi jangan pakai SQL khusus vendor)
- maatwebsite/excel untuk ekspor dan impor
- Pest untuk testing
- Queue sinkron, tanpa worker
- docker

## Perintah

Sesuaikan dengan skrip yang tersedia di proyek. Semua dijalankan dari root.

```bash
cp .env.example .env
cp src/.env.example src/.env
docker compose build
docker compose run --rm --no-deps app composer install
docker compose run --rm --no-deps app npm install
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm --no-deps app php artisan migrate:fresh --seed
docker compose up -d                      # server + vite
docker compose run --rm --no-deps app php artisan test
docker compose run --rm --no-deps app ./vendor/bin/pint
docker compose run --rm --no-deps app npm run build
```

`.env` di root untuk Docker Compose; `src/.env` untuk Laravel.

## Cara Bekerja

1. Ambil **satu task** dari `docs/TASKS.md` sesuai urutan dan dependensi. Jangan melompat atau menggabungkan banyak task.
2. Baca bagian PRD yang relevan dengan task itu.
3. Implementasikan, tulis Pest test, jalankan `php artisan test` dan `./vendor/bin/pint` lewat Docker.
4. Pastikan kriteria "Selesai bila" terpenuhi, lalu centang task di `docs/TASKS.md`.
5. Laporkan singkat: apa yang dibuat, file utama yang berubah, hasil test, dan asumsi yang diambil.

## Konvensi Kode

- `declare(strict_types=1);` di file PHP baru. TypeScript tanpa `any`.
- Controller tipis. Logika bisnis ada di `src/app/Actions` atau `src/app/Services`. Perhitungan indikator hanya di `MetricsService`, jangan diduplikasi di controller, ekspor, atau frontend.
- Validasi lewat Form Request. Otorisasi lewat Policy dan middleware peran, bukan pengecekan manual di view.
- Status, peran, dan sumber permohonan memakai PHP backed enum.
- Halaman React di `src/resources/js/pages`, komponen bersama di `src/resources/js/components`. Gunakan komponen shadcn/ui yang sudah ada sebelum membuat yang baru.
- Query agregat memakai query terkelompok. Hindari N+1 (pakai `with()` dan `withCount()`).
- Nama tabel, kolom, dan enum memakai Bahasa Indonesia sesuai PRD bagian 6 (contoh: `permohonan`, `diterima_at`). Nama class dan method memakai Bahasa Inggris.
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

- Kriteria task di `docs/TASKS.md` terpenuhi.
- `php artisan test` hijau dan `./vendor/bin/pint` bersih (lewat Docker).
- `npm run build` berhasil jika ada perubahan frontend.
- Tampilan diperiksa di lebar mobile dan desktop untuk halaman baru.
- Teks antarmuka berbahasa Indonesia dan tidak ada data kosong yang tampil rusak.
