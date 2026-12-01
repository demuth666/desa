# TASKS: SIMPEL-DESA

Daftar pekerjaan untuk agen AI. Rujukan kebutuhan ada di `PRD.md`, aturan kerja ada di `AGENTS.md`.

**Aturan umum untuk setiap task:** ikuti keputusan teknis (PRD bagian 2) dan aturan bisnis (PRD bagian 4), pakai PHP strict typing dan TypeScript, logika bisnis di Service/Action class (controller tipis), setiap task diakhiri dengan Pest test yang relevan dan lolos, jangan menambah fitur di luar cakupan. Kerjakan berurutan sesuai dependensi. Tandai `[x]` setelah task selesai dan seluruh test lolos.

## Fase 0: Fondasi

- [x] **T01. Inisialisasi proyek.**
  Buat proyek Laravel 12 dengan starter kit React (Inertia, TypeScript). Konfigurasi `.env` untuk PostgreSQL, timezone Asia/Jakarta, locale id, instal Pest dan maatwebsite/excel.
  *Selesai bila:* `php artisan test` hijau, halaman login tampil, koneksi DB berhasil.

- [x] **T02. Layout dan navigasi.**
  Terapkan token warna, radius, serta font Fraunces dan Public Sans dari `DESIGN.md` ke `resources/css/app.css` dan tema shadcn/ui (termasuk token status dan `primary-soft`), hapus pengaturan tema gelap bawaan. Buat layout aplikasi dengan sidebar yang menu-nya menyesuaikan peran, komponen dasar (tombol pil, kartu, input, badge status, tabel, keadaan kosong) sesuai `DESIGN.md`, semua teks Bahasa Indonesia.
  *Selesai bila:* tiap peran melihat menu berbeda dan halaman placeholder-nya, komponen dasar tampil sesuai `DESIGN.md` di mobile dan desktop, tidak ada hex warna di komponen.
  *Dependensi:* T01.

## Fase 1: Data dan Autentikasi

- [x] **T03. Migrasi, enum, model, factory.**
  Buat seluruh tabel di PRD bagian 6, enum (status, peran, sumber), relasi, dan factory.
  *Selesai bila:* `migrate:fresh` sukses dan relasi diuji.
  *Dependensi:* T01.

- [x] **T04. Peran dan otorisasi.**
  Middleware peran dan Policy sesuai matriks PRD bagian 3.
  *Selesai bila:* test akses per peran lolos (termasuk warga tidak bisa melihat milik warga lain).
  *Dependensi:* T03.

- [x] **T05. Registrasi warga dan seeder dasar.**
  Form daftar warga (validasi NIK 16 digit unik), seeder akun admin, kepala desa, dua perangkat desa, dan 12 jenis surat dengan SLA PRD bagian 4.2.
  *Selesai bila:* warga bisa daftar dan login, seeder berjalan.
  *Dependensi:* T03, T04.

## Fase 2: Alur Permohonan

- [x] **T06. Kelola jenis surat (admin).**
  CRUD, nonaktifkan, validasi `sla_jam` lebih dari 0.
  *Selesai bila:* jenis surat terpakai tidak dapat dihapus.
  *Dependensi:* T04.

- [x] **T07. Service pembuatan permohonan.**
  Action yang membuat nomor, menghitung `due_at`, mencatat log awal. Dipakai oleh warga, petugas, dan impor.
  *Selesai bila:* test nomor unik dan `due_at` benar.
  *Dependensi:* T03.

- [x] **T08. Pengajuan oleh warga.**
  Form pengajuan, daftar dan detail permohonan milik sendiri, aksi batalkan.
  *Selesai bila:* warga hanya bisa membatalkan status diterima miliknya.
  *Dependensi:* T05, T07.

- [x] **T09. Daftar permohonan dan input manual oleh petugas.**
  Tabel dengan pencarian, filter dasar, paginasi, NIK tersamar, formulir input manual (kaitkan akun warga bila NIK cocok).
  *Selesai bila:* data manual muncul di daftar dengan sumber `manual`.
  *Dependensi:* T07.

- [x] **T10. Alur status dan linimasa.**
  Service transisi status sesuai PRD 4.3, halaman detail dengan tombol aksi yang hanya menampilkan transisi valid, linimasa dari log.
  *Selesai bila:* transisi ilegal ditolak, timestamp dan log terisi, catatan wajib saat ditolak.
  *Dependensi:* T07, T09.

- [x] **T11. Kelola pengguna (admin).**
  CRUD pengguna, ubah peran, aktif/nonaktif, reset kata sandi.
  *Selesai bila:* pengguna nonaktif tidak bisa login.
  *Dependensi:* T04.

## Fase 3: Indikator dan Dashboard

- [x] **T12. MetricsService.**
  Service class untuk semua rumus PRD 4.4 dengan parameter filter (periode, jenis surat, petugas, status). Termasuk query tren harian/mingguan/bulanan, per jenis surat, per petugas, daftar terlambat dan hampir terlambat.
  *Selesai bila:* unit test dengan data terkontrol cocok dengan hitungan manual, termasuk kasus tepat di batas `due_at`.
  *Dependensi:* T07.

- [x] **T13. Halaman dashboard.**
  Kartu ringkasan, grafik tren, komposisi status, per jenis surat, tabel per petugas, tabel terlambat, filter periode. Tata letak dan palet grafik mengikuti `DESIGN.md` bagian 2 dan 6.
  *Selesai bila:* angka dashboard sama dengan hasil MetricsService dan tampil benar di mobile.
  *Dependensi:* T12, T10.

## Fase 4: Laporan, Ekspor, Impor

- [x] **T14. Halaman rekap.**
  Tabel dengan filter lengkap PRD F6, pencarian, paginasi, dan ringkasan agregat di atas tabel.
  *Selesai bila:* filter dapat dikombinasikan dan hasilnya konsisten dengan dashboard.
  *Dependensi:* T12.

- [x] **T15. Ekspor Excel.**
  Export `.xlsx` mengikuti filter aktif, dua sheet (data dan ringkasan), header dan lebar kolom rapi, durasi dalam jam.
  *Selesai bila:* jumlah baris file sama dengan hasil filter di layar.
  *Dependensi:* T14.

- [x] **T16. Impor CSV.**
  Templat CSV, unggah, pratinjau validasi, konfirmasi, laporan hasil, deteksi duplikat, validasi kronologi, referensi jenis surat berdasarkan kode.
  *Selesai bila:* file campuran valid/tidak valid menghasilkan hanya baris valid yang masuk, laporan gagal bisa diunduh, impor ulang file yang sama tidak menggandakan data.
  *Dependensi:* T07, T10.

## Fase 5: Survei Kepuasan

- [x] **T17. Form survei warga.**
  Ajakan muncul di permohonan selesai milik warga, tiga rating dan komentar, hanya sekali per permohonan. Komponen rating dan kartu ajakan mengikuti `DESIGN.md` bagian 5 dan 6.
  *Selesai bila:* pengisian kedua kali dan pengisian oleh bukan pemilik ditolak.
  *Dependensi:* T10.

- [x] **T18. Integrasi survei ke dashboard dan rekap.**
  Tambahkan skor rata-rata, komentar terbaru, dan kolom skor di rekap dan ekspor.
  *Selesai bila:* skor di dashboard sama dengan rata-rata data survei.
  *Dependensi:* T17, T13, T15.

## Fase 6: Kualitas dan Penyelesaian

- [x] **T19. Seeder demo.**
  Sekitar 300 permohonan fiktif selama 3 bulan dengan sebaran jenis surat, status, petugas, sebagian terlambat, dan sebagian bersurvei, supaya dashboard tampak hidup. Semua data (nama, NIK) fiktif.
  *Selesai bila:* `migrate:fresh --seed` menghasilkan dashboard dengan data yang bervariasi.
  *Dependensi:* T18.

- [ ] **T20. Kelengkapan pengujian.**
  Pastikan ada feature test untuk: otorisasi per peran, transisi status, perhitungan terlambat, rumus indikator, filter rekap, ekspor, impor, survei.
  *Selesai bila:* seluruh test lolos.
  *Dependensi:* T19.

- [ ] **T21. Poles dan dokumentasi.**
  Pesan validasi Bahasa Indonesia, tampilan data kosong, loading state, pengecekan responsif, `README.md` berisi cara menjalankan di lokal (instalasi, migrasi, seed, akun demo).
  *Selesai bila:* orang lain bisa menjalankan aplikasi dari nol hanya dengan mengikuti README.
  *Dependensi:* T20.

- [ ] **T22. Bahan pengujian prototipe.**
  Buat dokumen skenario uji dan kuesioner singkat untuk lima aspek di PRD bagian 8 (skala 1 sampai 5), plus daftar akun dan langkah uji per peran.
  *Selesai bila:* dokumen siap dipakai untuk uji bersama perangkat desa.
  *Dependensi:* T21.
