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

# Perintah Pengembangan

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

## Deploy ke Railway (Aplikasi + PostgreSQL)

1. Buat project di Railway, tambahkan service **PostgreSQL**, lalu tambahkan service dari repository ini (Root Directory biarkan `/` agar memakai `Dockerfile` produksi).
2. Atur **Variables** pada service Laravel di Railway:
   - `APP_NAME=SIMPEL-DESA`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=base64:...` (buat dari lokal: `docker compose run --rm --no-deps app php artisan key:generate --show`)
   - `APP_URL=https://<domain-railway-anda>`
   - `APP_TIMEZONE=Asia/Jakarta`
   - `APP_LOCALE=id`
   - `DB_CONNECTION=pgsql`
   - `DATABASE_URL=${{Postgres.DATABASE_URL}}`
   - `FILESYSTEM_DISK=s3` (jika memakai Railway Storage Bucket; pastikan sudah menjalankan `docker compose run --rm --no-deps app composer require league/flysystem-aws-s3-v3` dan menambahkan kredensial bucket: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` / `AWS_S3_BUCKET_NAME`, `AWS_ENDPOINT` / `AWS_ENDPOINT_URL`)
   - `SESSION_DRIVER=database`
   - `CACHE_STORE=database`
   - `QUEUE_CONNECTION=sync`
   - Opsional (hanya untuk seed awal): `RUN_SEED_ON_BOOT=true` — matikan/hapus setelah data awal masuk agar tidak terus menjalankan seeder tiap restart.
3. Atur **Healthcheck Path** ke `/up` (opsional, sudah tersedia di `src/bootstrap/app.php`).
4. Saat container startup, `docker/railway/start.sh` otomatis menjalankan `storage:link`, caching config/route/view, `php artisan migrate --force`, lalu menjalankan server pada `$PORT`.

### Mengakses PostgreSQL Railway dari Lokal

Untuk menjalankan migrasi/seeder atau inspeksi dari lokal ke database PostgreSQL Railway:

1. Salin `DATABASE_PUBLIC_URL` dari tab **Variables** service PostgreSQL di Railway.
2. Di `src/.env`, isi `DB_URL` dengan nilai tersebut dan atur `DB_SSLMODE=require` (serta komentari `DB_HOST`..`DB_PASSWORD`).
3. Jalankan perintah artisan dari Docker:

   ```bash
   docker compose run --rm --no-deps app php artisan migrate:status
   ```

> `src/phpunit.xml` memaksa `DB_URL` dan `DATABASE_URL` kosong serta mengarahkan test ke `simpel_desa_test` di container `db` lokal, sehingga `php artisan test` tidak akan menyentuh database Railway.

## Stack

- Laravel 12, PHP 8.3
- Inertia.js + React + TypeScript, Tailwind CSS, shadcn/ui
- PostgreSQL 16
- Pest
- maatwebsite/excel
