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
