# Fazar Phone

Aplikasi web PHP native untuk operasional toko/servis ponsel, dengan database MySQL-compatible.

## Menjalankan aplikasi

Ada dua cara yang didukung:

- **Docker Compose (disarankan):** environment PHP, Apache, dan MySQL dijalankan terpisah serta konsisten.
- **Instalasi manual dengan XAMPP:** gunakan Apache dan MySQL/MariaDB bawaan XAMPP di Windows.

Mulai dari panduan lengkap: **[Setup & Installation](docs/SETUP.md)**.

Panduan Docker: [DOCKER.md](DOCKER.md).

## Persyaratan

- PHP 8.x dengan ekstensi mysqli dan gd.
- MySQL atau MariaDB.
- Apache dengan mod_rewrite dan dukungan .htaccess untuk setup Apache.
- Docker Engine dan Docker Compose plugin jika memilih Docker.

## Struktur repository

- app/ — source code aplikasi PHP dan dump database awal.
- docs/ — panduan operasional, setup, dan pengujian.
- tests/ — pengujian aturan bisnis berbasis PHP CLI.
- compose.yaml dan Dockerfile — konfigurasi environment Docker.

## Catatan keamanan

- Jangan commit file .env, kredensial database, backup database, atau data operasional.
- Untuk Apache, arahkan document root ke folder app/, bukan root repository. Pastikan dump SQL tidak dapat diakses melalui HTTP.
- Akun contoh dan data awal pada dump database hanya untuk development/demo. Ganti kredensial sebelum penggunaan nyata.
- Jangan gunakan PHP built-in web server sebagai server production.

## Pengujian

Jalankan tes yang tersedia dari root repository:

~~~bash
php tests/servis_rules_test.php
php tests/tagihan_rules_test.php
~~~
