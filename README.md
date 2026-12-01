# SIMPEL-DESA

Sistem Informasi Monitoring Pelayanan Desa. Aplikasi Laravel 12 + Inertia/React untuk memantau waktu pelayanan, jumlah permohonan, penyelesaian, dan survei kepuasan warga.

Dokumen kebutuhan ada di `docs/PRD.md`, daftar pekerjaan di `docs/TASKS.md`, dan aturan kerja agen di `AGENTS.md`.

## Struktur Proyek

```text
.
├── src/                  # aplikasi Laravel
├── docs/                 # PRD dan daftar task
├── docker/               # konfigurasi pendukung container
├── Dockerfile
└── docker-compose.yml
```

- `.env` di root hanya dipakai Docker Compose (port dan kredensial PostgreSQL).
- `src/.env` dipakai aplikasi Laravel.

## Menjalankan dengan Docker

Prasyarat: Docker dan Docker Compose. Seluruh perintah PHP, Composer, Node, dan database dijalankan lewat container; tidak perlu memasang PHP atau Node di host.

1. Siapkan environment:

   ```bash
   cp .env.example .env
   cp src/.env.example src/.env
   ```

2. Build image dan nyalakan PostgreSQL:

   ```bash
   docker compose build
   docker compose up -d db
   ```

3. Pasang dependensi, buat application key, dan jalankan migrasi:

   ```bash
   docker compose run --rm --no-deps app composer install
   docker compose run --rm --no-deps app npm install
   docker compose run --rm --no-deps app php artisan key:generate
   docker compose run --rm --no-deps app php artisan migrate
   ```

4. Nyalakan aplikasi dan Vite:

   ```bash
   docker compose up -d
   ```

   Aplikasi tersedia di <http://localhost:8000>. Vite berjalan di port `5173`.

Database PostgreSQL dapat diakses dari host lewat port `5434` (bisa diubah dengan `DB_PORT` di `.env` root). Database pengembangan bernama `simpel_desa`; database test bernama `simpel_desa_test` dan dibuat otomatis saat volume database pertama kali diinisialisasi.

### Mengakses lewat ngrok

Pakai aset hasil build, bukan Vite dev server. Ini menghindari dua masalah ngrok gratis: halaman peringatan `ERR_NGROK_6024` dan CORS untuk aset lintas domain.

1. Samakan `APP_URL` di `src/.env` dengan domain tunnel Laravel dan biarkan `VITE_TUNNEL_HOST` kosong:

   ```dotenv
   APP_URL=https://<laravel>.ngrok-free.app
   VITE_TUNNEL_HOST=
   ```

2. Hentikan Vite dan build aset:

   ```bash
   docker compose stop vite
   docker compose exec app npm run build
   rm -f src/public/hot
   ```

3. Jalankan satu tunnel ke Laravel:

   ```bash
   ngrok http 8000
   ```

4. Buka domain tunnel Laravel. Jika muncul halaman peringatan ngrok, klik **Visit Site** sekali. Setelah itu semua aset dimuat dari domain yang sama.

Setiap ada perubahan frontend, ulangi `npm run build` sebelum reload. Untuk kembali ke mode dev lokal, jalankan `docker compose start vite`; `public/hot` akan dibuat ulang otomatis.

#### Mode dev dengan dua tunnel

Jika memakai ngrok berbayar atau cara lain yang tidak menampilkan halaman peringatan, Vite dev server bisa diekspos lewat tunnel terpisah. Isi host tunnel Vite (tanpa `https://`), jalankan `ngrok http 5173`, lalu restart Vite:

```dotenv
VITE_TUNNEL_HOST=<vite>.ngrok-free.app
```

Pada ngrok gratis cara ini tidak andal: request modul dari domain Laravel ke domain Vite diblokir CORS karena halaman peringatan ngrok mencegatnya.

## Perintah Pengembangan

```bash
# Test (memakai database PostgreSQL test)
docker compose run --rm --no-deps app php artisan test

# Format PHP
docker compose run --rm --no-deps app ./vendor/bin/pint

# Build frontend
docker compose run --rm --no-deps app npm run build

# Artisan, Composer, dan npm lain
docker compose exec app php artisan <perintah>
docker compose run --rm --no-deps app composer <perintah>
docker compose run --rm --no-deps app npm <perintah>
```

## Stack

- Laravel 12, PHP 8.3
- Inertia.js + React + TypeScript, Tailwind CSS, shadcn/ui
- PostgreSQL 16
- Pest
- maatwebsite/excel
