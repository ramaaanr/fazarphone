# Menjalankan Fazar Phone dengan Docker Compose

Panduan lengkap termasuk instalasi manual XAMPP, import database, dan troubleshooting tersedia di [docs/SETUP.md](docs/SETUP.md).

## Persyaratan

- Docker Engine
- Docker Compose plugin (docker compose)

## Persiapan

Dari root repository:

~~~bash
cp .env.example .env
~~~

Di Windows PowerShell:

~~~powershell
Copy-Item .env.example .env
~~~

Edit .env dan ganti DB_PASSWORD serta DB_ROOT_PASSWORD. Jangan commit file .env.

## Build dan jalankan

~~~bash
docker compose up -d --build
docker compose ps
~~~

Buka http://localhost:8080 (atau port yang ditentukan oleh APP_PORT).

**Import database awal satu kali setelah service database siap:**

Linux/macOS/WSL:

~~~bash
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < app/db_fazarphone.sql
~~~

Windows PowerShell:

~~~powershell
Get-Content .\app\db_fazarphone.sql | docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
~~~

Compose tidak meng-import ulang dump secara otomatis. Database tersimpan di volume mysql_data; gambar hadiah tersimpan di volume hadiah_uploads.

## Operasi harian

~~~bash
docker compose ps
docker compose logs -f web db
docker compose down
~~~

docker compose down mempertahankan volume. **Jangan gunakan docker compose down -v kecuali memang ingin menghapus database dan semua gambar upload.**

Lihat [docs/SETUP.md](docs/SETUP.md) untuk detail konfigurasi, backup/reset, setup XAMPP, dan troubleshooting.
