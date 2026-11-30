# Menjalankan Fazar Phone dengan Docker

## Persyaratan

- Docker Engine
- Docker Compose plugin (`docker compose`)

## Persiapan dan menjalankan

Dari root repository:

```bash
cp .env.example .env
```

Ubah `DB_PASSWORD` dan `DB_ROOT_PASSWORD` di `.env` sebelum menjalankan aplikasi.
Gunakan password yang berbeda dan jangan commit file `.env`.

```bash
docker compose up -d --build
```

Buka aplikasi di `http://localhost:8080` (atau port yang ditentukan oleh `APP_PORT`).

Periksa status dan log:

```bash
docker compose ps
docker compose logs -f web db
```

Hentikan container tanpa menghapus data:

```bash
docker compose down
```

## Penyimpanan data

- `db_data`: data MariaDB.
- `hadiah_uploads`: gambar hadiah yang diunggah aplikasi.

Dump `app/db_fazarphone.sql` diimpor otomatis hanya ketika volume database masih kosong.
Mengubah file SQL setelah volume database terbentuk tidak akan mengimpor ulang dump tersebut.

Untuk menghapus seluruh data dan menginisialisasi database dari dump lagi:

```bash
docker compose down -v
docker compose up -d --build
```

**Perhatian:** `docker compose down -v` menghapus database dan seluruh gambar hadiah yang tersimpan di volume Docker.

## Catatan arsitektur

Aplikasi berjalan pada PHP-FPM-free Apache image (`php:8.4-apache`), jadi Nginx tidak diperlukan.
Apache mengaktifkan `mod_rewrite` dan mengizinkan `.htaccess` agar aturan aplikasi tetap berfungsi.
PHP `mysqli` digunakan untuk akses MariaDB dan `gd` untuk pemrosesan gambar hadiah.
File SQL dikecualikan dari build context agar tidak disajikan sebagai file statis dari web root; Compose memasangnya langsung ke direktori inisialisasi MariaDB.
