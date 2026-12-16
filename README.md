<p align="center">
  <img alt="CI" src="https://github.com/nanutechsolution/klinikku/actions/workflows/ci.yml/badge.svg"> <img alt="PHP" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white"> <img alt="SQLite" src="https://img.shields.io/badge/SQLite-4479A1?style=flat-square&logo=sqlite&logoColor=white"> <img alt="License" src="https://img.shields.io/badge/License-MIT-2ea44f?style=flat-square">
  <a href="https://wa.me/6287750124895"><img alt="Konsultasi WhatsApp" src="https://img.shields.io/badge/Konsultasi-WhatsApp%20%2B62%20877%205012%204895-25D366?style=flat-square&logo=whatsapp&logoColor=white"></a>
  <a href="https://github.com/nanutechsolution/nanutechsolution.github.io"><img alt="Katalog Produk" src="https://img.shields.io/badge/Katalog-Produk%20PT%20Nanu%20Tech%20Solution-0969da?style=flat-square"></a>
</p>

# KlinikKu

> Loket antrean klinik dan catatan kunjungan pasien

KlinikKu adalah aplikasi operasional klinik skala kecil: pendaftaran pasien di loket dengan nomor antrean otomatis harian, pemanggilan pasien ke ruang periksa, serta pencatatan kunjungan (diagnosa, tindakan, resep) yang menutup antrean terkait.

## Latar belakang & tujuan

Klinik kecil dan praktik mandiri umumnya mengelola antrean dengan kertas bernomor sembarangan dan rekam kunjungan di buku register. KlinikKu menggantikan keduanya dengan antrean harian terstruktur (A-001, A-002, ...) yang terpantau statusnya dari Menunggu → Dilayani → Selesai, sementara setiap kunjungan selesai otomatis tercatat sebagai rekam medis dasar pasien.

## Target pengguna

Klinik umum kecil, praktik dokter mandiri, dan loket pendaftaran fasilitas kesehatan tingkat pertama (alat bantu administrasi internal, bukan rekam medis elektronik resmi).

## Fitur utama

- Loket pendaftaran: pilih pasien dan dokter tujuan, isi keluhan, nomor antrean hari itu terbit otomatis (A-001, A-002, ...).
- Pemanggilan berurutan dengan status antrean real-time: Menunggu, Dilayani, Selesai (dan Batal tersedia pada data).
- Penyelesaian kunjungan satu form: diagnosa, tindakan, dan resep tersimpan sebagai kunjungan pasien, sekaligus menutup antrean.
- Master data dokter (nama, spesialisasi, jadwal) dan pasien (tanggal lahir, golongan darah, kontak).
- Dashboard klinik: kunjungan hari ini, antrean menunggu, jumlah pasien, dan antrean berjalan.
- Laporan kunjungan 7 hari terakhir dan keluhan terbanyak, siap dicetak.
- Modul Dokter: tambah, tampil daftar, cari, ubah, hapus data dokter. Tenaga medis praktik beserta spesialisasi dan jadwalnya.
- Modul Pasien: tambah, tampil daftar, cari, ubah, hapus data pasien. Data pasien terdaftar (data contoh pada instalasi awal).
- Modul Antrean: tambah, tampil daftar, cari, ubah, hapus data antrean. Nomor antrean harian beserta status layanannya.
- Modul Kunjungan: tambah, tampil daftar, cari, ubah, hapus data kunjungan. Catatan kunjungan selesai beserta diagnosa dan resep.
- Menu Loket / Ambil Antrean (`?r=custom&c=loket`).
- Menu Kelola Antrean (`?r=custom&c=antrean`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Admin Klinik | Admin Klinik |
| `staff` | `staff123` | Petugas Loket | Nia Petugas |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `dokter` — Dokter: `id`, `nama` (text), `spesialis` (text), `jadwal` (text), `telepon` (text), `created_at`, `updated_at`.
- `pasien` — Pasien: `id`, `nama` (text), `tanggal_lahir` (date), `jenis_kelamin` (options), `gol_darah` (options), `telepon` (text), `alamat` (textarea), `created_at`, `updated_at`.
- `antrean` — Antrean: `id`, `tanggal` (date), `nomor` (text), `pasien_id` (ref), `dokter_id` (ref), `keluhan` (text), `status` (options), `created_at`, `updated_at`.
- `kunjungan` — Kunjungan: `id`, `pasien_id` (ref), `dokter_id` (ref), `antrean_id` (number), `tanggal` (date), `diagnosa` (text), `tindakan` (text), `resep` (textarea), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-dokter.png](docs/screenshots/03-dokter.png)
![04-pasien.png](docs/screenshots/04-pasien.png)
![05-antrean.png](docs/screenshots/05-antrean.png)
![06-kunjungan.png](docs/screenshots/06-kunjungan.png)
![07-loket.png](docs/screenshots/07-loket.png)
![08-antrean.png](docs/screenshots/08-antrean.png)
![09-form-tambah.png](docs/screenshots/09-form-tambah.png)
![10-laporan.png](docs/screenshots/10-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- K
- l
- i
- n
- i
- k
- K
- u
-  
- a
- d
- a
- l
- a
- h
-  
- a
- l
- a
- t
-  
- b
- a
- n
- t
- u
-  
- a
- n
- t
- r
- e
- a
- n
-  
- d
- a
- n
-  
- c
- a
- t
- a
- t
- a
- n
-  
- k
- u
- n
- j
- u
- n
- g
- a
- n
-  
- i
- n
- t
- e
- r
- n
- a
- l
- ,
-  
- B
- U
- K
- A
- N
-  
- r
- e
- k
- a
- m
-  
- m
- e
- d
- i
- s
-  
- e
- l
- e
- k
- t
- r
- o
- n
- i
- k
-  
- r
- e
- s
- m
- i
-  
- d
- a
- n
-  
- t
- i
- d
- a
- k
-  
- m
- e
- n
- g
- g
- a
- n
- t
- i
- k
- a
- n
-  
- k
- e
- w
- a
- j
- i
- b
- a
- n
-  
- f
- a
- s
- i
- l
- i
- t
- a
- s
-  
- k
- e
- s
- e
- h
- a
- t
- a
- n
-  
- m
- e
- m
- a
- t
- u
- h
- i
-  
- r
- e
- g
- u
- l
- a
- s
- i
-  
- r
- e
- k
- a
- m
-  
- m
- e
- d
- i
- s
- .
-  
- D
- a
- t
- a
-  
- p
- a
- s
- i
- e
- n
-  
- p
- a
- d
- a
-  
- a
- p
- l
- i
- k
- a
- s
- i
-  
- i
- n
- i
-  
- a
- d
- a
- l
- a
- h
-  
- d
- a
- t
- a
-  
- c
- o
- n
- t
- o
- h
- ;
-  
- j
- a
- n
- g
- a
- n
-  
- g
- u
- n
- a
- k
- a
- n
-  
- u
- n
- t
- u
- k
-  
- d
- a
- t
- a
-  
- p
- a
- s
- i
- e
- n
-  
- n
- y
- a
- t
- a
-  
- t
- a
- n
- p
- a
-  
- a
- u
- d
- i
- t
-  
- k
- e
- a
- m
- a
- n
- a
- n
-  
- d
- a
- n
-  
- k
- e
- p
- a
- t
- u
- h
- a
- n
-  
- t
- e
- r
- s
- e
- n
- d
- i
- r
- i
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.

---

## Konsultasi & Implementasi

Produk ini dikembangkan dan didukung oleh **PT Nanu Tech Solution** (Sumba, NTT).
Untuk kebutuhan **implementasi di institusi Anda, pelatihan pengguna, pendampingan deployment**, atau pengembangan lanjutan:

- **WhatsApp:** [+62 877-5012-4895](https://wa.me/6287750124895)
- **Email:** ranusate151126@gmail.com
- **Website:** [nanutechsolution.com](https://nanutechsolution.com)
- **Katalog produk:** [github.com/nanutechsolution/nanutechsolution.github.io](https://github.com/nanutechsolution/nanutechsolution.github.io)

