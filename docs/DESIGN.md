# DESIGN: SIMPEL-DESA

Panduan tampilan untuk seluruh antarmuka. Wajib diikuti oleh agen AI saat mengerjakan halaman React. Kebutuhan fungsional ada di `PRD.md`.

## 1. Arah Desain

Tampilan terinspirasi dari **karakter** Ko-fi.com: cerah, ramah, bersih, dan terasa santai walau tetap tertata. Yang diambil adalah gayanya, bukan identitas mereknya.

Ciri gaya yang diterapkan:
- Sudut membulat besar di kartu, input, dan panel.
- Tombol berbentuk pil (rounded-full) yang tebal dan mudah ditekan.
- Banyak ruang kosong, kartu besar dengan satu pesan jelas.
- Huruf sans-serif membulat yang bersahabat.
- Warna latar hangat (krem), bukan putih dingin atau abu-abu korporat.
- Ilustrasi sederhana dan bahasa yang hangat untuk keadaan kosong, sukses, dan sapaan.

**Palet warna sengaja berbeda dari Ko-fi** (biru dan merah-koral). SIMPEL-DESA memakai **hijau** sebagai warna utama, **krem** sebagai latar, dan **kuning matahari** sebagai aksen.

**Jangan** memakai logo, ilustrasi, ikon karakter, atau teks Ko-fi. Semua aset dibuat sendiri atau memakai lucide-react.

Aplikasi ini alat kerja, jadi gaya ramah tidak boleh mengorbankan keterbacaan data. Dashboard dan tabel tetap padat informasi dan rapi.

## 2. Warna

### Token inti

| Token | Hex | Penggunaan |
|---|---|---|
| `background` | `#FFFBF2` | Latar halaman (krem) |
| `card` | `#FFFFFF` | Kartu, panel, popover |
| `foreground` | `#1B2A24` | Teks utama |
| `muted-foreground` | `#5B6B64` | Teks sekunder |
| `border` | `#E8E2D4` | Garis kartu dan tabel |
| `muted` | `#F4EFE3` | Latar header tabel, area tidak aktif |
| `primary` | `#17805A` | Tombol utama, tautan, item menu aktif |
| `primary-hover` | `#0F6B49` | Hover tombol utama |
| `primary-foreground` | `#FFFFFF` | Teks di atas primary |
| `primary-soft` | `#E6F6EF` | Latar item aktif, tombol sekunder, highlight |
| `accent` | `#FFC53D` | Aksen dekoratif (sorotan, ikon kecil, badge baru) |
| `accent-foreground` | `#3D2C00` | Teks di atas accent |
| `destructive` | `#D6393E` | Tombol hapus, galat |
| `ring` | `#17805A` | Cincin fokus (opacity 30%) |

Kontras teks sudah dipilih memenuhi WCAG AA (primary dengan putih sekitar 4,9:1). Jangan memakai `accent` sebagai warna teks di atas latar terang.

### Warna status permohonan

Selalu tampil sebagai badge pil dengan titik warna dan label teks. **Jangan mengandalkan warna saja**, label wajib ada.

| Status | Latar | Teks | Titik |
|---|---|---|---|
| Diterima | `#EEF1F4` | `#3B4754` | `#8A97A6` |
| Diproses | `#E3EFFE` | `#1A5BB5` | `#2F7DE1` |
| Selesai | `#E1F5EC` | `#0F6B49` | `#1F9D6B` |
| Ditolak | `#F1E9FB` | `#5B2E91` | `#8B5CF6` |
| Dibatalkan | `#F1EFEA` | `#6B665C` | `#A8A294` |
| Terlambat | `#FDE8E8` | `#B42328` | `#E5484D` |
| Hampir terlambat | `#FFF1CC` | `#8A5A00` | `#F5A524` |

### Palet grafik (Recharts)

- Status: gunakan warna **titik** dari tabel di atas, konsisten di semua grafik.
- Seri umum (tren, per jenis surat): `#17805A`, `#F5A524`, `#2F7DE1`, `#8B5CF6`, `#14B8A6`, `#64748B`.
- Grid dan sumbu memakai `#E8E2D4` dan `#5B6B64`. Tooltip mengikuti gaya kartu.

### Implementasi

Ganti variabel warna di `resources/css/app.css` (starter kit memakai Tailwind v4 dengan variabel CSS untuk shadcn/ui) agar seluruh komponen otomatis mengikuti token ini. Tambahkan token status dan `primary-soft` sebagai variabel dan utilitas Tailwind tambahan. Jangan menulis hex langsung di komponen.

```css
:root {
  --radius: 1rem;
  --background: #FFFBF2;
  --foreground: #1B2A24;
  --card: #FFFFFF;
  --card-foreground: #1B2A24;
  --popover: #FFFFFF;
  --popover-foreground: #1B2A24;
  --primary: #17805A;
  --primary-foreground: #FFFFFF;
  --secondary: #E6F6EF;
  --secondary-foreground: #0F6B49;
  --muted: #F4EFE3;
  --muted-foreground: #5B6B64;
  --accent: #FFC53D;
  --accent-foreground: #3D2C00;
  --destructive: #D6393E;
  --border: #E8E2D4;
  --input: #D9D2C0;
  --ring: #17805A;
}
```

Versi 1 hanya **mode terang**. Hapus atau sembunyikan pengaturan tema gelap bawaan starter kit.

## 3. Tipografi

- Font: **Nunito** (sans-serif membulat, lisensi terbuka). Pasang lewat paket `@fontsource-variable/nunito` agar berjalan offline di lokal. Fallback: `ui-sans-serif, system-ui, sans-serif`.
- Judul halaman: 28 sampai 32 px, bobot 800. Judul kartu: 18 sampai 20 px, bobot 700.
- Teks isi: 16 px (14 px untuk tabel padat), bobot 400 sampai 500, tinggi baris 1,5.
- Angka KPI di dashboard: 32 sampai 40 px, bobot 800, `font-variant-numeric: tabular-nums`.
- Gunakan sentence case, jangan huruf kapital semua kecuali label sangat kecil.

## 4. Bentuk, Jarak, dan Gerak

- Satuan jarak kelipatan 4 px. Jarak antar kartu 16 sampai 24 px. Padding kartu 20 sampai 24 px.
- Radius: kartu dan panel `1.25rem`, input dan select `0.75rem`, tombol dan badge `9999px`, avatar bulat penuh.
- Bayangan lembut dan hangat, misalnya `0 1px 2px rgb(61 44 0 / 6%), 0 8px 24px rgb(61 44 0 / 6%)`. Hindari bayangan hitam pekat.
- Garis tepi 1 px `border`. Kartu yang bisa diklik naik sedikit saat hover (translateY -2 px).
- Transisi 150 sampai 200 ms, ease-out. Hormati `prefers-reduced-motion`.
- Ikon: lucide-react, stroke 2, ukuran 20 px (16 px di dalam badge dan tabel).

## 5. Komponen

**Tombol.** Pil, tinggi 44 px (kecil 36 px), teks bobot 700. Varian: *primary* (isi hijau, teks putih), *secondary* (isi `primary-soft`, teks hijau tua), *outline* (garis `border`, latar putih), *ghost*, *destructive*. Fokus berupa cincin 3 px `ring` 30%.

**Input dan form.** Tinggi 44 px, radius 0.75rem, latar putih, label di atas field (bobot 600), teks bantuan 14 px `muted-foreground`, pesan galat berwarna `destructive` dengan ikon, bukan warna saja.

**Kartu.** Putih, radius 1.25rem, garis tipis, bayangan lembut. Kartu KPI dashboard: ikon dalam lingkaran `primary-soft`, angka besar, label kecil, perubahan dibanding periode lalu bila ada.

**Tabel.** Dibungkus kartu bulat dengan `overflow-hidden`. Header berlatar `muted`, teks 13 px bobot 700. Baris dipisah garis tipis, hover `primary-soft` 40%. Kolom status memakai badge pil. Di mobile tabel bisa digulir horizontal atau berubah menjadi daftar kartu.

**Badge status.** Pil, tinggi 24 sampai 28 px, titik 8 px di kiri, label bobot 600 (lihat tabel warna status).

**Sidebar.** Latar putih, garis kanan tipis, item menu berbentuk pil. Item aktif berlatar `primary-soft` dengan teks `primary` dan bobot 700. Di mobile menjadi laci (sheet) dengan tombol menu di atas.

**Linimasa status.** Garis vertikal dengan titik warna sesuai status, waktu relatif dan absolut (WIB), petugas dan catatan.

**Rating survei.** Lima pilihan besar yang mudah disentuh (bintang atau emoji sederhana) dengan label teks ("Kurang" sampai "Sangat baik"), bukan hanya ikon.

**Keadaan kosong.** Ilustrasi SVG sederhana buatan sendiri (bentuk geometris, warna dari palet), judul pendek, kalimat satu baris, dan satu tombol aksi.

## 6. Tata Letak per Halaman

- **Login dan daftar:** dua kolom di desktop. Kiri panel `primary-soft` dengan ilustrasi sederhana dan satu kalimat sambutan, kanan formulir dalam kartu. Di mobile hanya formulir.
- **Dashboard (admin, perangkat desa, kepala desa):** filter periode di atas dalam bentuk pil, baris kartu KPI (6 kartu, dua baris di tablet), lalu grafik tren lebar penuh, dua grafik berdampingan (komposisi status, per jenis surat), tabel per petugas, tabel terlambat dan hampir terlambat. Tabel terlambat diberi penekanan visual agar langsung terlihat.
- **Beranda warga:** sapaan dengan nama, satu tombol besar **Ajukan surat**, lalu daftar permohonan terakhir sebagai kartu dengan badge status dan linimasa ringkas. Ajakan survei muncul sebagai kartu berlatar `accent` lembut pada permohonan yang selesai.
- **Rekap:** bar filter di atas (pil dan select), ringkasan agregat dalam kartu kecil, tabel di bawah, tombol **Ekspor Excel** sebagai tombol sekunder di kanan atas.
- **Detail permohonan:** dua kolom (informasi dan aksi di kiri, linimasa di kanan). Tombol aksi hanya menampilkan transisi yang valid.
- **Impor CSV:** langkah bertahap (unduh templat, unggah, pratinjau, hasil) dengan indikator langkah berbentuk pil.

## 7. Nada Bahasa

Ramah, jelas, sopan, dan tidak kaku. Bahasa Indonesia baku yang hangat, hindari istilah teknis di sisi warga.
- Sapaan: "Halo, Ibu Sari." Aksi: "Ajukan surat", "Lihat status", "Simpan perubahan".
- Sukses: "Permohonan berhasil dikirim. Nomor Anda SD-20261126-0001."
- Kosong: "Belum ada permohonan. Yuk, ajukan surat pertama Anda."
- Galat: jelaskan masalah dan cara memperbaikinya, jangan menyalahkan pengguna.
- Di sisi petugas dan dashboard, gunakan label ringkas dan netral.

## 8. Aksesibilitas dan Responsif

- Kontras teks minimal WCAG AA. Fokus keyboard selalu terlihat.
- Target sentuh minimal 44 x 44 px.
- Status, galat, dan keterlambatan tidak boleh hanya dibedakan lewat warna.
- Breakpoint utama: mobile (di bawah 640 px), tablet (640 sampai 1024 px), desktop (1024 px ke atas). Dashboard harus nyaman dibaca di ketiganya.
- Semua gambar dekoratif memakai `alt=""`, gambar bermakna punya teks alternatif.

## 9. Daftar Periksa untuk Setiap Halaman Baru

- [ ] Memakai token warna, bukan hex langsung.
- [ ] Tombol berbentuk pil, kartu dan input memakai radius sesuai bagian 4.
- [ ] Status memakai badge dengan label teks.
- [ ] Ada keadaan kosong, loading, dan galat.
- [ ] Diperiksa di lebar mobile dan desktop.
- [ ] Teks Bahasa Indonesia dengan nada sesuai bagian 7.
- [ ] Tidak ada aset atau teks dari Ko-fi.
