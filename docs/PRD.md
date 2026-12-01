# PRD: SIMPEL-DESA

Sistem Informasi Monitoring Pelayanan Desa. Versi 1.0, 25 November 2026.

Dokumen ini adalah sumber kebenaran untuk kebutuhan produk. Daftar pekerjaan ada di `TASKS.md`, aturan kerja untuk agen AI ada di `AGENTS.md`.

## 1. Ringkasan

SIMPEL-DESA adalah aplikasi web internal untuk satu pemerintah desa guna memantau kualitas pelayanan administrasi (surat-menyurat) lewat tiga indikator: **waktu pelayanan**, **jumlah permohonan**, dan **penyelesaian** (selesai, diproses, terlambat). Ditambah satu fitur tambahan: **survei kepuasan** warga. Aplikasi bukan pengganti Wa Kepo atau e-Office Desa Kabupaten Sumedang.

**Konteks:** tugas kuliah, dijalankan lokal (tanpa hosting), untuk demo dan pengujian prototipe.

**Tujuan:**
1. Mencatat permohonan layanan beserta waktu mulai dan selesai secara terintegrasi.
2. Menampilkan indikator kinerja dalam satu dashboard.
3. Menyediakan rekap dan ekspor Excel untuk evaluasi kinerja perangkat desa.
4. Mengukur kepuasan warga setelah layanan selesai.

**Di luar cakupan (v1):** hosting dan deployment, notifikasi WhatsApp/email, tanda tangan digital, unggah lampiran dokumen, kalender hari libur, integrasi API ke sistem lain, multi-desa.

## 2. Keputusan Teknis

| Aspek | Keputusan |
|---|---|
| Backend | Laravel 12, PHP 8.3+ |
| Frontend | Inertia.js + React (TypeScript) memakai starter kit React Laravel 12. Blade hanya dipakai sebagai root template (`app.blade.php`), seluruh halaman dibuat di React. |
| UI | Tailwind CSS + shadcn/ui, grafik memakai Recharts. Tampilan wajib mengikuti `DESIGN.md`: seluruh halaman memakai arah Navy Arsip (navy, netral sejuk, periwinkle). |
| Database | **PostgreSQL 16**. Kode wajib memakai Eloquent/Query Builder tanpa SQL khusus vendor, sehingga bisa pindah ke MySQL hanya dengan mengubah `.env`. Jika di laptop lebih mudah memakai MySQL (Laragon/XAMPP), itu juga diperbolehkan. |
| Excel/CSV | maatwebsite/excel |
| Testing | Pest (feature test untuk aturan bisnis utama) |
| Lokal | Timezone Asia/Jakarta, locale id, seluruh antarmuka berbahasa Indonesia |
| Queue | Sinkron (tanpa worker), karena hanya lokal |

## 3. Peran dan Hak Akses

Empat peran: **admin**, **perangkat_desa**, **kepala_desa**, **warga**. Satu pengguna memiliki satu peran.

| Kemampuan | Admin | Perangkat desa | Kepala desa | Warga |
|---|---|---|---|---|
| Registrasi/login | ya | ya | ya | ya (daftar mandiri) |
| Ajukan permohonan sendiri | - | - | - | ya |
| Input permohonan manual (warga datang langsung) | ya | ya | - | - |
| Lihat semua permohonan | ya | ya | ya (baca saja) | hanya milik sendiri |
| Ubah status permohonan | ya | ya | - | batalkan miliknya (status Diterima saja) |
| Dashboard indikator | ya | ya | ya | - |
| Rekap, filter, ekspor Excel | ya | ya | ya | - |
| Impor CSV | ya | ya | - | - |
| Kelola jenis surat dan SLA | ya | - | - | - |
| Kelola pengguna | ya | - | - | - |
| Isi survei kepuasan | - | - | - | ya (permohonan miliknya yang selesai) |

## 4. Aturan Bisnis

### 4.1 Jenis surat (12, dapat dikelola admin)

Surat pengantar KTP dan KK, keterangan domisili, keterangan usaha, SKTM, keterangan belum menikah, pengantar SKCK, keterangan tanah/bangunan, keterangan ahli waris, keterangan beda nama, keterangan penghasilan dan serbaguna, keterangan kehilangan dan kebakaran, keterangan berada di luar kota.

### 4.2 SLA dan keterlambatan

Standar waktu belum diketahui, jadi digunakan **nilai awal yang bisa diubah admin** per jenis surat (dalam jam kalender, tanpa memperhitungkan hari libur). Nilai awal untuk seeder, perlu divalidasi ke perangkat desa saat pengujian:

| Kelompok | Jenis surat | SLA awal |
|---|---|---|
| Cepat | Pengantar KTP dan KK, domisili, belum menikah, pengantar SKCK, kehilangan dan kebakaran, berada di luar kota | 24 jam |
| Sedang | Keterangan usaha, SKTM, penghasilan dan serbaguna, beda nama | 48 jam |
| Rumit | Keterangan tanah/bangunan, ahli waris | 72 jam |

Saat permohonan dibuat, hitung dan simpan `due_at = diterima_at + sla_jam`. Perubahan SLA di kemudian hari tidak mengubah permohonan yang sudah ada.

### 4.3 Status dan transisi

Status: `diterima`, `diproses`, `selesai`, `ditolak`, `dibatalkan`.

- diterima → diproses → selesai
- diterima atau diproses → ditolak (catatan alasan wajib)
- diterima → dibatalkan (oleh warga pemilik atau petugas)
- selesai, ditolak, dibatalkan adalah status akhir, tidak bisa diubah lagi.
- Setiap perubahan mengisi timestamp terkait (`diproses_at`, `selesai_at`) dan menulis satu baris ke log status.

**Terlambat bukan status tersimpan**, melainkan hasil perhitungan:
- Belum selesai (diterima/diproses) dan waktu sekarang melebihi `due_at`; atau
- Selesai dengan `selesai_at` melebihi `due_at`.

### 4.4 Rumus indikator

- **Durasi layanan** = `selesai_at - diterima_at`, hanya untuk status selesai. Ditampilkan sebagai rata-rata, median, dan maksimum.
- **Jumlah permohonan** = hitungan berdasarkan `diterima_at`, dikelompokkan harian, mingguan, bulanan.
- **Tingkat penyelesaian** = selesai / (total dikurangi dibatalkan).
- **Ketepatan waktu** = selesai tepat waktu / total selesai.
- Ditolak dan dibatalkan dihitung di total, tetapi tidak masuk indikator durasi dan keterlambatan.

### 4.5 Data pribadi

NIK, nama, nomor HP, dan alamat disimpan penuh di database lokal. Di tabel daftar, NIK ditampilkan tersamar (contoh `3204********0001`), dan lengkap hanya di halaman detail untuk admin dan perangkat desa. Seeder demo wajib memakai data fiktif.

## 5. Kebutuhan Fungsional

### F1. Autentikasi
Login email + kata sandi untuk semua peran. Warga dapat daftar sendiri (nama, NIK 16 digit unik, email, nomor HP, kata sandi). Akun admin, perangkat desa, dan kepala desa dibuat oleh admin. Pembatasan percobaan login (rate limit).

### F2. Pengajuan permohonan oleh warga
Formulir: jenis surat, keperluan/keterangan. Data pemohon terisi otomatis dari profil. Sistem membuat nomor permohonan (format `SD-YYYYMMDD-0001`) dan mencatat `diterima_at`. Warga melihat daftar dan detail permohonan miliknya beserta linimasa status.

### F3. Input permohonan manual oleh petugas
Formulir untuk warga yang datang langsung: nama, NIK, nomor HP, jenis surat, keterangan, dan opsi waktu diterima (default sekarang). Jika NIK cocok dengan akun warga, permohonan dikaitkan ke akun tersebut. Sumber dicatat `manual`.

### F4. Pengelolaan status
Petugas mengambil permohonan (menjadi petugas penanggung jawab), mengubah status sesuai aturan 4.3, dan boleh menambah catatan. Seluruh riwayat tampil sebagai linimasa di halaman detail.

### F5. Dashboard indikator
Untuk admin, perangkat desa, kepala desa. Filter periode (hari ini, 7 hari, bulan ini, rentang kustom). Isi:
- Kartu ringkasan: total permohonan, selesai, diproses, terlambat, rata-rata durasi, rata-rata skor kepuasan.
- Grafik tren jumlah permohonan (toggle harian/mingguan/bulanan).
- Grafik komposisi status dan jumlah per jenis surat.
- Tabel kinerja per petugas (jumlah ditangani, rata-rata durasi, jumlah terlambat).
- Tabel permohonan terlambat dan hampir terlambat (sisa waktu kurang dari 25% SLA), diurutkan paling mendesak.

### F6. Rekap laporan dan ekspor Excel
Halaman tabel dengan filter: periode, jenis surat, status, petugas, keterlambatan (semua/tepat waktu/terlambat). Pencarian nama atau nomor. Tombol **Ekspor Excel (.xlsx)** mengikuti filter aktif, kolom: nomor, tanggal diterima, pemohon, jenis surat, petugas, status, tanggal selesai, durasi (jam), batas waktu, keterlambatan, skor kepuasan. Sheet kedua berisi ringkasan agregat.

### F7. Impor CSV
Halaman impor untuk admin dan perangkat desa, untuk memasukkan data permohonan historis atau data dari sistem lain. Alur: unduh templat CSV, unggah, **pratinjau dan validasi** per baris, konfirmasi impor, lalu ringkasan hasil (berhasil/gagal) dengan unduhan laporan baris yang gagal.

Kolom: `nama_pemohon`, `nik_pemohon`, `no_hp` (opsional), `kode_jenis_surat`, `diterima_at`, `status`, `diproses_at` (opsional), `selesai_at` (opsional), `keterangan` (opsional), `catatan` (opsional; wajib untuk status `ditolak`). Baris valid tetap masuk walau ada baris lain yang gagal. Kronologi harus masuk akal: `selesai` tidak boleh sebelum `diterima`, waktu tidak boleh di masa depan, dan baris `selesai` tanpa `diproses_at` memakai waktu `diterima` sebagai waktu proses agar linimasa tetap urut. Jika NIK cocok dengan akun warga, permohonan ditautkan ke akun tersebut. Sumber dicatat `import`. Impor dijalankan dalam transaksi per batch dan aman dari duplikasi berdasarkan kombinasi NIK, jenis surat, dan `diterima_at`; indeks unik di database menjadi pengaman terakhir.

### F8. Survei kepuasan
Setelah permohonan berstatus selesai, warga pemilik melihat ajakan mengisi survei (sekali per permohonan). Isi: rating 1 sampai 5 untuk kecepatan, keramahan petugas, dan kejelasan informasi, plus komentar opsional. Skor rata-rata tampil di dashboard dan rekap, serta daftar komentar terbaru di dashboard.

### F9. Administrasi
Admin mengelola jenis surat (nama, kode, SLA jam, aktif/nonaktif) dan pengguna (tambah, ubah peran, aktif/nonaktif, reset kata sandi). Jenis surat yang sudah dipakai tidak boleh dihapus, hanya dinonaktifkan.

## 6. Model Data

- **users**: id, name, email (unik), password, role, nik (unik, nullable untuk non-warga), no_hp, alamat, is_active, timestamps.
- **jenis_surat**: id, kode (unik), nama, sla_jam, is_active, timestamps.
- **permohonan**: id, nomor (unik), user_id (nullable, warga), nama_pemohon, nik_pemohon, no_hp_pemohon, jenis_surat_id, keterangan, status, sumber (`warga`/`manual`/`import`), petugas_id (nullable), diterima_at, diproses_at, selesai_at, due_at, catatan, timestamps, soft deletes. Indeks: status, diterima_at, due_at, jenis_surat_id, petugas_id, user_id; indeks unik (nik_pemohon, jenis_surat_id, diterima_at) untuk mencegah duplikasi impor.
- **permohonan_status_logs**: id, permohonan_id, status_dari, status_ke, diubah_oleh, catatan, created_at.
- **survei_kepuasan**: id, permohonan_id (unik), user_id, rating_kecepatan, rating_keramahan, rating_kejelasan, skor_rata, komentar, timestamps.

Status, peran, dan sumber dibuat sebagai PHP backed enum.

## 7. Kebutuhan Non-Fungsional

- Antarmuka Bahasa Indonesia penuh, format tanggal Indonesia, waktu WIB.
- Responsif (nyaman di HP untuk warga, di desktop untuk dashboard).
- Tampilan konsisten dengan `DESIGN.md` (token warna, tipografi Fraunces dan Public Sans, komponen, nada bahasa). Hanya mode terang.
- Keamanan dasar: Policy per peran, Form Request validation, proteksi CSRF, hash kata sandi, NIK tersamar di daftar.
- Logika perhitungan indikator berada di satu service class (`MetricsService`) agar dashboard, rekap, dan ekspor konsisten.
- Query agregat memakai satu query terkelompok, bukan loop (hindari N+1).
- Dashboard tetap lancar dengan 5.000 data permohonan.

## 8. Kriteria Keberhasilan

Selaras dengan aspek pengujian di proposal.

| Aspek | Ukuran |
|---|---|
| Kemudahan penggunaan | Perangkat desa dapat input dan ubah status tanpa bantuan, dicek lewat kuesioner |
| Ketepatan pencatatan | Data input sama dengan data di rekap dan ekspor |
| Pemantauan waktu | Durasi tiap permohonan selesai tampil benar |
| Pemantauan penyelesaian | Jumlah selesai, diproses, terlambat di dashboard sama dengan hitungan manual |
| Manfaat sistem | Kepala desa dapat menunjuk jenis surat atau petugas yang paling sering terlambat |

## 9. Asumsi yang Perlu Dikonfirmasi

1. SLA awal 24/48/72 jam adalah tebakan, mohon divalidasi ke narasumber atau dosen. Karena bisa diubah admin, tidak mengubah kode.
2. Perhitungan memakai jam kalender, bukan jam kerja atau hari libur.
3. Survei hanya untuk permohonan yang terkait akun warga (permohonan manual tanpa akun tidak bisa disurvei).
4. Satu orang satu peran.
5. Tidak ada unggah lampiran dokumen persyaratan.
6. PostgreSQL dipilih sebagai default, boleh diganti MySQL tanpa mengubah kode.
