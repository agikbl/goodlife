# Good Life Parepare — UI Desktop (1440px) untuk Figma

Frame desktop hasil pembacaan UI aplikasi asli (`backend/admin/*` dan `frontend/pages/beranda.php`).
Layout, warna, font, radius, shadow, dan aset diambil langsung dari CSS + gambar proyek, jadi tampilannya sama dengan aplikasi yang jalan.

## File

| File | Ukuran | Isi |
|---|---|---|
| `01_Admin_Dashboard_Desktop.svg` | 1440 × 1529 | Dashboard admin (sidebar + laporan) — **import ke Figma** |
| `02_Beranda_Pelanggan_Desktop.svg` | 1440 × 1916 | Beranda sisi pelanggan — **import ke Figma** |
| `01_Admin_Dashboard_Desktop.png` | 2880 × 3058 | Ekspor 2× untuk dilihat / lampiran laporan |
| `02_Beranda_Pelanggan_Desktop.png` | 2880 × 3832 | Ekspor 2× |
| `preview.html` | — | Buka di browser untuk lihat kedua frame + spesifikasi |
| `admin-dashboard.html`, `beranda-pelanggan.html` | — | Markup + CSS asli (bisa dibuka langsung, dipakai untuk generate SVG) |
| `vectorize.js` | — | Skrip DOM→SVG yang dipakai untuk menghasilkan kedua SVG |

## Cara import ke Figma

1. Buka file Figma → drag & drop `01_Admin_Dashboard_Desktop.svg` dan `02_Beranda_Pelanggan_Desktop.svg` ke canvas.
2. Tiap SVG masuk sebagai frame 1440px dengan layer terpisah (rect, text, image) — bukan gambar flat.
3. Kalau muncul dialog *missing font*: pilih **Fraunces** dan **Karla** (dua-duanya font Google, tersedia di Figma). Berat yang dipakai: Fraunces 400/600/700, Karla 400/500/700.
4. Untuk frame baru di ukuran lain: klik frame → *Resize* → 1440 lebar, tinggi bebas.

## Spesifikasi desain

**Warna**
- `#16321F` hijau tua (sidebar, judul, tombol utama)
- `#234A2E` hijau sedang (hover, teks brand)
- `#3E7A4F` hijau aksen (bar chart, link, garis aktif)
- `#F4F5F3` abu latar · `#DEE1DB` garis/border · `#5B615C` teks sekunder
- Badge: `#D9EEE0`/`#1B6232` (sukses), `#FFF3CD`/`#936915` (peringatan), `#F8DEDB`/`#9C3428` (bahaya)

**Tipografi**
- Judul: Fraunces 600 (H1 40px, H2 21.6px, angka statistik 32px)
- Body: Karla 400/500/700 (14.5px tabel, 13px label, 15.2px tombol)

**Komponen**
- Radius kartu 14px · pill 999px · shadow `0 12px 30px rgba(22,50,31,.08)`
- Sidebar admin: 245px, latar foto `gud.png` + overlay hijau 80%
- Konten utama admin: padding 32px 40px 48px; grid statistik 3 kolom; area laporan 1.7fr / 1fr
- Beranda pelanggan: kontainer maksimal 1180px, hero tinggi 760px, kartu info menumpuk -51px

## Data contoh di frame admin

Angka di dashboard disusun konsisten supaya enak dilihat dosen:
omzet lunas **Rp1.284.000**, **47** pesanan, **96** porsi, **6** pesanan aktif,
grafik omzet per jam 15:00–23:00 (total sama dengan omzet), menu terlaris 5 item, 6 baris rekap transaksi.
Ganti angka di `admin-dashboard.html` lalu jalankan ulang `vectorize.js` kalau mau nilai lain.

## Regenerate

```bash
# dari root proyek
python -m http.server 8765
# buka http://127.0.0.1:8765/design/desktop/admin-dashboard.html
# lalu jalankan vectorize.js di console (window.__IMG diisi dulu dengan data URI gambar)
```
