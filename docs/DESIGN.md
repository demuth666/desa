# DESIGN: SIMPEL-DESA

Panduan tampilan untuk seluruh antarmuka. Wajib diikuti oleh agen AI saat mengerjakan halaman React. Kebutuhan fungsional ada di `PRD.md`.

## 1. Arah Desain

Arah visual: **Navy Arsip**. Bahasa bentuknya membulat, lapang, dan hangat, lalu diterjemahkan ke dunia kantor desa: kertas arsip, buku register, tinta navy, dan cap periwinkle. Hasilnya harus terasa tenang, presisi, dan berwibawa, bukan ceria atau kekanak-kanakan.

Ciri gaya yang diterapkan:
- Latar kertas netral yang tenang, bukan putih menyilaukan.
- Kartu besar dengan sudut membulat 20 px dan garis tipis.
- Tombol dan badge berbentuk pil; navigasi memakai sudut 10 px agar tidak semuanya pil.
- Ruang lega, satu fokus utama per layar, dan satu momen visual yang kaya.
- Judul besar memakai Fraunces (serif), teks antarmuka memakai Public Sans.
- Aksen periwinkle hanya untuk detail kecil seperti cap, garis judul, dan angka penting.

**Palet sengaja berbeda dari Ko-fi** (biru cerah dan koral). SIMPEL-DESA memakai navy indigo, netral sejuk, dan periwinkle.

**Jangan** memakai logo, ilustrasi, ikon karakter, atau teks Ko-fi. Semua ilustrasi dibuat sendiri atau memakai lucide-react; lambang pemerintah memakai `public/logo.png` apa adanya.

Aplikasi ini alat kerja, jadi gaya arsip tidak boleh mengorbankan keterbacaan data. Dashboard dan tabel tetap padat informasi dan rapi.

### 1.1 Halaman welcome

Halaman welcome memakai arah **Navy Arsip** yang sama: kertas netral, tinta navy, panel navy indigo, dan cap periwinkle. Dunia yang diambil adalah meja registrasi surat desa: lembar surat fisik, nomor permohonan, cap registrasi, dan buku register. Hasilnya tenang dan formal, bukan ceria.

Halaman welcome hanya memuat **satu bagian**, yaitu hero dua kolom. Alur dan batas waktu diwakili oleh contoh slip dan satu kalimat di hero, bukan bagian terpisah.

Aturan halaman welcome:
- Latar `#F4F5F7`, teks `#00105B`, panel `#1E2266`, garis `#C9CFDF`, dan aksen `#6061B6`.
- Satu momen visual kaya: lembar surat netral dengan nomor permohonan dan cap registrasi periwinkle di dalam panel navy pada hero.
- Garis hairline 1 px, kartu radius 20 px, panel navy radius 24 px, dan lembar surat radius 6 px.
- Bayangan hanya pada lembar surat, netral dan lembut. Tanpa bayangan offset, gradien, glow, atau garis 3–4 px.
- Judul hero dan judul bagian memakai Fraunces bobot 500; teks antarmuka memakai Public Sans 400–600.
- Aksen periwinkle hanya untuk cap registrasi, titik status pada contoh slip, dan cincin fokus. Jangan memakai periwinkle sebagai latar atau teks berulang.
- Cincin fokus memakai `landing-accent` penuh agar tetap terlihat di atas latar terang.
- Badge status pada contoh slip memakai palet landing: latar `landing-soft` 50%, teks `landing-deep`, titik `landing-accent`. Halaman aplikasi tetap memakai warna status di bagian 2.
- Ilustrasi kartun, stiker miring, dan blok warna mint, butter, coral, serta sky tidak dipakai lagi.
- Semua halaman memakai palet inti yang sama; halaman welcome hanya mengganti latar panel dan lembar suratnya.

## 2. Warna

### Token inti

Palet inti dibangun dari tiga lapis: netral sejuk `#F4F5F7` untuk kertas dan permukaan, navy `#00105B` untuk tinta dan aksi utama, serta periwinkle `#6061B6` untuk aksen. Turunan netral dipakai untuk kartu, garis, dan area tidak aktif; aksen lembut hanya muncul di atas panel navy.

| Token | Hex | Penggunaan |
|---|---|---|
| `background` | `#F4F5F7` | Latar halaman (netral sejuk) |
| `card` | `#FCFCFD` | Kartu, panel, popover |
| `foreground` | `#0C1338` | Teks utama |
| `muted-foreground` | `#5B5F76` | Teks sekunder dan meta |
| `border` | `#DCE0E6` | Garis kartu dan tabel |
| `muted` | `#EDEFF3` | Latar header tabel, area tidak aktif |
| `primary` | `#00105B` | Tombol utama, tautan, item menu aktif |
| `primary-hover` | `#000A3D` | Hover tombol utama |
| `primary-foreground` | `#FCFCFD` | Teks di atas primary |
| `primary-soft` | `#E7EAF4` | Latar item aktif, tombol sekunder, highlight |
| `secondary` | `#E9EBF0` | Tombol sekunder netral |
| `secondary-foreground` | `#2A3157` | Teks di atas secondary |
| `accent` | `#6061B6` | Aksen dekoratif: cap, garis, satu angka penting |
| `accent-ink` | `#4A4B9D` | Aksen sebagai teks di atas latar terang |
| `accent-soft` | `#DCE2F2` | Cap dan aksen lembut di atas panel navy |
| `accent-foreground` | `#FCFCFD` | Teks di atas accent |
| `destructive` | `#A4473F` | Tombol hapus, galat |
| `ring` | `#6061B6` | Cincin fokus (opacity 20–25%) |

Kontras teks sudah dipilih memenuhi WCAG AA. Jangan memakai `accent` mentah sebagai warna teks di atas latar terang; gunakan `accent-ink`. Periwinkle lembut `#DCE2F2` tidak dipakai sebagai teks atau garis tipis di atas latar terang karena kontrasnya rendah; di atas panel navy warna itu boleh dipakai untuk cap.

### Palet halaman welcome

Token ini hanya dipakai di halaman welcome. Nilainya mengikuti palet inti, hanya panel dan lembar surat yang dibuat khusus.

| Token | Hex | Penggunaan |
|---|---|---|
| `landing-paper` | `#F4F5F7` | Latar halaman dan lembar surat |
| `landing-ink` | `#00105B` | Teks utama dan tombol utama |
| `landing-deep` | `#1E2266` | Panel hero dan teks sekunder |
| `landing-soft` | `#C9CFDF` | Garis hairline, cincin lembut, latar badge contoh |
| `landing-accent` | `#6061B6` | Cap registrasi, titik status, dan cincin fokus |

### Warna status permohonan

Selalu tampil sebagai badge pil dengan titik warna dan label teks. **Jangan mengandalkan warna saja**, label wajib ada.

| Status | Latar | Teks | Titik |
|---|---|---|---|
| Diterima | `#ECEEF1` | `#4D5262` | `#8B8E9E` |
| Diproses | `#E6E9F7` | `#29396F` | `#5A69A3` |
| Selesai | `#E4EFE9` | `#1E5C4A` | `#347A62` |
| Ditolak | `#F1EAE7` | `#5F3D37` | `#8E655D` |
| Dibatalkan | `#ECEDE8` | `#55504A` | `#938C7F` |
| Terlambat | `#F0ECEA` | `#8A372F` | `#B25449` |
| Hampir terlambat | `#F7EED9` | `#76581F` | `#B18A3B` |

### Palet grafik (Recharts)

- Status: gunakan warna **titik** dari tabel di atas, konsisten di semua grafik.
- Seri umum: `#00105B`, `#6061B6`, `#8A76B8`, `#5B6677`, `#7F927F`, `#8A8275`.
- Satu seri utama memakai `#00105B`; seri lain memakai langkah netral atau warna palet di atas.
- Grid dan sumbu memakai `#DCE0E6` dan `#5B5F76`. Tooltip mengikuti gaya kartu.

### Implementasi

Ganti variabel warna di `resources/css/app.css` (Tailwind v4 dengan variabel CSS untuk shadcn/ui) agar seluruh komponen otomatis mengikuti token ini. Tambahkan token status dan `accent-ink` sebagai variabel dan utilitas Tailwind tambahan. Jangan menulis hex langsung di komponen.

```css
:root {
  --radius: 1.25rem;
  --background: #f4f5f7;
  --foreground: #0c1338;
  --card: #fcfcfd;
  --card-foreground: #0c1338;
  --popover: #fcfcfd;
  --popover-foreground: #0c1338;
  --primary: #00105b;
  --primary-hover: #000a3d;
  --primary-foreground: #fcfcfd;
  --primary-soft: #e7eaf4;
  --secondary: #e9ebf0;
  --secondary-foreground: #2a3157;
  --muted: #edeff3;
  --muted-foreground: #5b5f76;
  --accent: #6061b6;
  --accent-foreground: #fcfcfd;
  --accent-ink: #4a4b9d;
  --accent-soft: #dce2f2;
  --destructive: #a4473f;
  --border: #dce0e6;
  --input: #d2d6de;
  --ring: #6061b6;
}
```

Versi 1 hanya **mode terang**. Hapus atau sembunyikan pengaturan tema gelap bawaan starter kit.

## 3. Tipografi

- **Fraunces Variable** untuk judul halaman, judul hero, judul kartu besar, dan angka KPI. Bobot 500, maksimal 600. Pasang lewat `@fontsource-variable/fraunces`.
- **Public Sans Variable** untuk antarmuka, teks isi, label, tabel, dan tombol. Bobot 400, 500, 600. Pasang lewat `@fontsource-variable/public-sans`.
- Fallback: `ui-sans-serif, system-ui, sans-serif` untuk UI dan `Georgia, serif` untuk judul.
- Judul halaman: 30–32 px, bobot 500, line-height 1.1, tracking -0.015em.
- Hero: 56–60 px desktop, 40–44 px mobile, bobot 500, line-height 1.05–1.08.
- Judul kartu: 18–20 px Public Sans, bobot 600.
- Teks isi: 15–16 px, bobot 400, line-height 1.6. Tabel 13–14 px.
- Angka KPI: 32–40 px Fraunces, bobot 500, `font-variant-numeric: tabular-nums`.
- Jangan memakai bobot 700–900, huruf kapital semua, tracking lebar, atau italic untuk penekanan. Halaman welcome memakai Fraunces 500 untuk judul dan Public Sans untuk teks antarmuka.
- Gunakan sentence case di semua label dan judul.

## 4. Bentuk, Jarak, dan Gerak

- Satuan jarak kelipatan 4 px. Jarak antar kartu 16–24 px. Padding kartu 20–24 px, panel 24–32 px.
- Radius: kartu dan tabel `1.25rem` (20 px), dialog dan panel `1.5rem` (24 px), input/select/nav `0.625rem` (10 px), tombol dan badge `9999px`, avatar bulat penuh.
- Bayangan netral: `0 1px 2px rgb(12 16 55 / 4%), 0 12px 32px rgb(12 16 55 / 6%)`. Jangan memakai bayangan berwarna.
- Garis tepi 1 px `border`. Jangan memakai glow, gradien hue, atau bayangan berwarna.
- Khusus welcome: garis hairline 1 px, panel navy tua radius 24 px, lembar surat radius 6 px, dan bayangan netral lembut hanya pada lembar surat.
- Transisi 150–200 ms, `ease-out`. Hanya transisi warna, latar, garis, opacity, dan transform. Hormati `prefers-reduced-motion`.
- Ikon: lucide-react, ukuran 16–18 px, stroke 1.5, warna mengikuti peran teks.
- Fokus keyboard selalu terlihat: cincin 3 px `ring` opacity 20–25%.

## 5. Komponen

**Tombol.** Pil, tinggi 44 px (kecil 36 px, besar 48 px), teks bobot 600. Varian: *primary* (isi navy, teks putih), *secondary* (isi `secondary`, teks gelap), *outline* (garis `border`, latar kartu), *ghost*, *destructive*. Hover mengubah warna permukaan, tekan mengecil 2%. Fokus berupa cincin 3 px.

**Input dan form.** Tinggi 44 px, radius 10 px, latar kartu, label di atas field (bobot 500), teks bantuan 14 px `muted-foreground`, pesan galat berwarna `destructive` dengan ikon, bukan warna saja. Ring fokus periwinkle tipis.

**Kartu.** Latar kartu, radius 20 px, garis tipis, bayangan lembut. Judul kartu 18 px bobot 600. Kartu besar boleh memakai judul Fraunces 22–26 px.

**Tabel.** Dibungkus kartu bulat dengan `overflow-hidden`. Header berlatar `muted` 70%, teks 12 px bobot 600 `muted-foreground`. Baris dipisah garis tipis, hover `muted` 40%. Tinggi baris 56–64 px. Kolom status memakai badge pil. Di mobile tabel berubah menjadi daftar kartu dengan aksi tiga kolom yang rapi.

**Badge status.** Pil, tinggi 24 px, titik 6 px di kiri, label 12 px bobot 500 (lihat tabel warna status).

**Sidebar.** Lebar 256 px, latar `#F8F9FB`, garis kanan tipis. Item menu tinggi 36 px, radius 10 px, ikon 18 px, jarak label 10 px. Item aktif berlatar `primary-soft` dengan garis tipis `primary/15`, teks `primary`, bobot 600. Label grup "Menu" 11 px, muted, jarak 24 px di atas dan 8 px di bawah. Di mobile menjadi laci (sheet).

**Linimasa status.** Garis vertikal dengan titik warna sesuai status, waktu relatif dan absolut (WIB), petugas dan catatan. Gaya seperti buku register, bukan kartu terpisah per baris.

**Rating survei.** Lima pilihan besar yang mudah disentuh dengan label teks ("Kurang" sampai "Sangat baik"), bukan hanya ikon.

**Keadaan kosong.** Ilustrasi garis sederhana buatan sendiri (lembar arsip dan cap periwinkle), judul pendek Fraunces, satu kalimat, dan satu tombol aksi bila perlu. Jangan memakai ilustrasi kartun di halaman aplikasi.

**Cap register.** Detail khas produk: cap bulat kecil bergaris ganda dengan teks "SIMPEL / SD / DESA". Di atas kertas netral cap memakai periwinkle `accent`; di atas panel navy cap memakai periwinkle lembut `accent-soft` agar tetap terbaca. Dipakai hemat di hero, panel masuk, dan momen nomor permohonan. Jangan dipakai sebagai pola latar.

**Logo.** Memakai lambang dari `public/logo.png` apa adanya, tanpa digambar ulang, diberi gradien, atau dibungkus bingkai dekoratif. Di permukaan terang lambang tampil langsung; di panel navy diletakkan di atas bidang kertas (`primary-foreground`) agar warna dan detailnya tetap terbaca. Ukuran 40–48 px di header dan 44 px di dalam panel masuk.

**Komponen khusus welcome.** Panel navy indigo dengan lembar surat netral, nomor permohonan, dan cap registrasi bulat; tombol pil navy. Tidak ada stiker, bayangan offset, ilustrasi kartun, kartu alur, atau kartu layanan.

## 6. Tata Letak per Halaman

- **Login dan daftar:** satu kolom dengan panel formulir di tengah halaman (lebar maksimal 440 px). Header tipis berisi lambang, nama desa, dan tautan kembali ke beranda; panel formulir memuat judul, satu kalimat konteks, dan cap register kecil di sudut kanan atas. Di mobile hanya header ringkas, formulir, dan satu baris meta footer.
- **Dashboard (admin, perangkat desa, kepala desa):** filter periode di atas dalam bentuk pil, baris kartu KPI (6 kartu, dua baris di tablet), lalu grafik tren lebar penuh, dua grafik berdampingan (komposisi status, per jenis surat), tabel per petugas, tabel terlambat dan hampir terlambat. Tabel terlambat diberi penekanan visual agar langsung terlihat. Satu grafik utama harus jelas paling besar; blok data lain berupa tabel atau daftar.
- **Beranda warga:** sapaan dengan nama, satu tombol besar **Ajukan surat**, lalu daftar permohonan terakhir sebagai kartu dengan badge status dan linimasa ringkas. Ajakan survei muncul sebagai kartu berlatar `accent` lembut pada permohonan yang selesai.
- **Rekap:** bar filter di atas (pil dan select), ringkasan agregat dalam kartu kecil, tabel di bawah, tombol **Ekspor Excel** sebagai tombol sekunder di kanan atas.
- **Detail permohonan:** dua kolom (informasi dan aksi di kiri, linimasa di kanan). Tombol aksi hanya menampilkan transisi yang valid.
- **Impor CSV:** langkah bertahap (unduh templat, unggah, pratinjau, hasil) dengan indikator langkah berbentuk pil.
- **Welcome:** header tipis, satu bagian hero dua kolom dengan panel navy tua berisi lembar surat dan cap registrasi, tombol pil navy, dan footer. Tidak ada bagian alur, layanan, atau ajakan terpisah. Layar pertama memenuhi tinggi viewport dengan konten di tengah.
- **Halaman modul belum aktif:** judul halaman, satu badge "Segera hadir", dan satu keadaan kosong yang tenang di tengah ruang yang tersisa. Jangan membuat kartu placeholder besar dengan ilustrasi kartun.

## 7. Nada Bahasa

Ramah, jelas, sopan, dan tidak kaku. Bahasa Indonesia baku yang hangat, hindari istilah teknis di sisi warga.
- Sapaan: "Halo, Ibu Sari." Aksi: "Ajukan surat", "Lihat status", "Simpan perubahan".
- Sukses: "Permohonan berhasil dikirim. Nomor Anda SD-20261126-0001."
- Kosong: "Belum ada permohonan. Yuk, ajukan surat pertama Anda."
- Galat: jelaskan masalah dan cara memperbaikinya, jangan menyalahkan pengguna.
- Di sisi petugas dan dashboard, gunakan label ringkas dan netral.
- Tanpa tanda seru, tanpa titik di akhir label pendek, tanpa kata hiperbolik.

## 8. Aksesibilitas dan Responsif

- Kontras teks minimal WCAG AA. Fokus keyboard selalu terlihat.
- Target sentuh minimal 44 x 44 px.
- Status, galat, dan keterlambatan tidak boleh hanya dibedakan lewat warna.
- Breakpoint utama: mobile (di bawah 640 px), tablet (640 sampai 1024 px), desktop (1024 px ke atas). Dashboard harus nyaman dibaca di ketiganya.
- Semua gambar dekoratif memakai `alt=""`, gambar bermakna punya teks alternatif.
- Angka memakai format Indonesia dan `tabular-nums`; waktu dalam WIB.

## 9. Daftar Periksa untuk Setiap Halaman Baru

- [ ] Memakai token warna, bukan hex langsung.
- [ ] Tombol berbentuk pil; kartu radius 20 px, input 10 px, dialog 24 px.
- [ ] Judul memakai Fraunces bobot 500–600; teks UI memakai Public Sans. Halaman welcome mengikuti aturan yang sama.
- [ ] Status memakai badge dengan label teks.
- [ ] Ada keadaan kosong, loading, dan galat.
- [ ] Diperiksa di lebar mobile dan desktop.
- [ ] Teks Bahasa Indonesia dengan nada sesuai bagian 7.
- [ ] Tidak ada aset, logo, ilustrasi, atau teks dari Ko-fi maupun Plant22.
- [ ] Tidak ada gradien hue, glow, emoji, atau bayangan berwarna.
- [ ] Halaman welcome mengikuti aturan Navy Arsip bagian 1.1.
