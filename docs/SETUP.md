# Setup dan Instalasi Fazar Phone

Dokumen ini menjelaskan setup dari repository bersih untuk development lokal. Pilih salah satu metode: Docker Compose atau XAMPP di Windows.

## 1. Persyaratan aplikasi

Aplikasi menggunakan PHP native, ekstensi mysqli untuk koneksi database dan gd untuk pemrosesan gambar. Database awal tersedia di app/db_fazarphone.sql.

| Komponen | Kebutuhan |
|---|---|
| PHP | PHP 8.x; Docker image menggunakan PHP 8.4 |
| PHP extensions | mysqli, gd |
| Database | MySQL 8.x atau MariaDB yang kompatibel |
| Web server | Apache dengan mod_rewrite dan AllowOverride All untuk aturan .htaccess |
| Upload gambar | Folder app/assets/img/hadiah harus writable oleh proses PHP/Apache |

> Gunakan data dump hanya untuk development/demo. Dump berisi data contoh dan kredensial akun contoh; jangan menggunakannya sebagai data production.

## 2. Metode A — Docker Compose (disarankan)

Docker adalah metode yang paling konsisten karena versi PHP, ekstensi, Apache, dan database sudah didefinisikan oleh repository.

### 2.1. Persiapan

Install Docker Engine dan Docker Compose plugin. Pastikan perintah berikut tersedia:

~~~bash
docker --version
docker compose version
~~~

Clone repository dan masuk ke root project:

~~~bash
git clone https://github.com/ramaaanr/fazarphone.git
cd fazarphone
~~~

Buat file environment:

~~~bash
cp .env.example .env
~~~

Di Windows PowerShell:

~~~powershell
Copy-Item .env.example .env
~~~

Edit .env. Ganti kedua password dengan nilai lokal yang kuat dan berbeda:

~~~dotenv
APP_PORT=8080
DB_DATABASE=db_fazarphone
DB_USERNAME=fazarphone
DB_PASSWORD=ganti-password-aplikasi
DB_ROOT_PASSWORD=ganti-password-root
~~~

Jangan commit .env.

### 2.2. Build dan jalankan service

~~~bash
docker compose up -d --build
docker compose ps
~~~

Buka:

- Aplikasi: http://localhost:8080
- Database dari host: 127.0.0.1:3307 (berguna untuk TablePlus/DBeaver)
- Database dari container aplikasi: host db, port 3306

**Penting — import database awal:** Compose menyediakan service MySQL dan volume persisten, tetapi dump SQL tidak di-import otomatis. Import dump satu kali setelah database siap.

Linux/macOS/WSL:

~~~bash
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < app/db_fazarphone.sql
~~~

Windows PowerShell:

~~~powershell
Get-Content .\app\db_fazarphone.sql | docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
~~~

Jika PowerShell mengalami masalah encoding saat mengirim dump, jalankan perintah Bash dari Git Bash/WSL atau gunakan client MySQL dari host.

### 2.3. Verifikasi

~~~bash
docker compose ps
docker compose logs --tail=100 web db
~~~

Pastikan service web dan db berjalan. Login ke aplikasi melalui browser setelah database berhasil di-import.

### 2.4. Operasi harian dan data

Hentikan container tanpa menghapus database maupun upload:

~~~bash
docker compose down
~~~

Jalankan kembali:

~~~bash
docker compose up -d
~~~

Data MySQL disimpan di named volume mysql_data; gambar hadiah yang diunggah disimpan di hadiah_uploads.

> **PERINGATAN:** docker compose down -v menghapus kedua volume tersebut. Database dan file gambar yang tersimpan di sana akan hilang. Gunakan hanya jika memang ingin reset total dan sudah memiliki backup.

Jika ingin reset database development, backup dahulu data yang diperlukan. Setelah volume database benar-benar diinisialisasi ulang, import kembali app/db_fazarphone.sql dengan langkah di atas.

## 3. Metode B — XAMPP di Windows (manual)

Untuk development manual di Windows, gunakan **Apache XAMPP + MySQL/MariaDB XAMPP**. Ini lebih representatif daripada php -S, terutama karena aplikasi memiliki aturan .htaccess.

### 3.1. Persiapan project

Install XAMPP yang menyertakan PHP 8.x dan MySQL/MariaDB. Clone repository di lokasi di luar web root, misalnya:

~~~powershell
git clone https://github.com/ramaaanr/fazarphone.git C:\projects\fazarphone
~~~

Jangan menaruh seluruh root repository sebagai document root. Folder repository berisi dokumentasi, konfigurasi Docker, dan dump SQL yang tidak seharusnya dipublikasikan sebagai file web.

### 3.2. Aktifkan ekstensi PHP

Buka file php.ini dari XAMPP Control Panel (Apache → Config → PHP (php.ini)). Pastikan ekstensi berikut aktif (hapus tanda titik koma di depannya jika ada):

~~~ini
extension=mysqli
extension=gd
~~~

Pastikan juga upload aktif dan ukuran upload memadai:

~~~ini
file_uploads=On
upload_max_filesize=10M
post_max_size=12M
~~~

Restart Apache setelah mengubah php.ini. Verifikasi melalui phpinfo() sementara atau php -m dari PHP CLI XAMPP; hapus file phpinfo setelah pemeriksaan.

### 3.3. Buat database dan import dump

1. Buka XAMPP Control Panel.
2. Start **Apache** dan **MySQL**.
3. Buka phpMyAdmin, biasanya http://localhost/phpmyadmin.
4. Buat database bernama db_fazarphone dengan collation utf8mb4_unicode_ci.
5. Pilih database tersebut → **Import** → pilih C:\projects\fazarphone\app\db_fazarphone.sql → **Import/Go**.
6. Pastikan tabel aplikasi sudah terbentuk.

Untuk penggunaan lokal sederhana, konfigurasi bawaan aplikasi mencoba koneksi ke localhost:3306, database db_fazarphone, user root, dan password kosong. Ini sesuai konfigurasi XAMPP standar yang belum mengubah kredensial MySQL.

**Lebih baik:** buat user database khusus untuk aplikasi, bukan memakai root. Contoh dijalankan di tab SQL phpMyAdmin:

~~~sql
CREATE USER 'fazarphone'@'localhost' IDENTIFIED BY 'password-lokal-yang-kuat';
GRANT ALL PRIVILEGES ON db_fazarphone.* TO 'fazarphone'@'localhost';
FLUSH PRIVILEGES;
~~~

Jika memakai user khusus atau port database non-default, sesuaikan nilai koneksi lokal di app/config/conn.php (hostname, port, username, password, database). Jangan commit kredensial lokal ke Git.

### 3.4. Konfigurasikan Apache VirtualHost

Rekomendasi: gunakan VirtualHost agar URL lokal bersih dan document root tepat mengarah ke folder aplikasi.

Edit C:\xampp\apache\conf\extra\httpd-vhosts.conf, tambahkan:

~~~apache
<VirtualHost *:80>
    ServerName fazarphone.local
    DocumentRoot "C:/projects/fazarphone/app"

    <Directory "C:/projects/fazarphone/app">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Files "db_fazarphone.sql">
        Require all denied
    </Files>
</VirtualHost>
~~~

Pastikan konfigurasi VirtualHost di-include di C:\xampp\apache\conf\httpd.conf (baris berikut tidak boleh dikomentari):

~~~apache
Include conf/extra/httpd-vhosts.conf
~~~

Pastikan mod_rewrite aktif di httpd.conf:

~~~apache
LoadModule rewrite_module modules/mod_rewrite.so
~~~

Tambahkan pemetaan host di file Windows C:\Windows\System32\drivers\etc\hosts (edit Notepad sebagai Administrator):

~~~text
127.0.0.1 fazarphone.local
~~~

Restart Apache dari XAMPP Control Panel. Buka http://fazarphone.local.

Jika port 80 sedang dipakai service lain, ubah VirtualHost dan port Apache XAMPP sesuai konfigurasi yang digunakan, lalu akses dengan port tersebut.

### 3.5. Alternatif sederhana tanpa VirtualHost

Jika tidak ingin mengubah konfigurasi Apache, salin **isi folder app/** ke folder C:\xampp\htdocs\fazarphone\. Jangan salin file db_fazarphone.sql ke dalam folder yang bisa diakses browser; simpan dump di luar htdocs setelah proses import.

Aktifkan mod_rewrite dan AllowOverride All untuk direktori tersebut, lalu buka:

~~~text
http://localhost/fazarphone/
~~~

VirtualHost tetap lebih disarankan karena document root dapat diarahkan langsung ke direktori aplikasi tanpa mengekspos root repository.

## 4. PHP built-in server (opsi cepat, bukan rekomendasi utama)

Untuk pemeriksaan cepat saja, jalankan dari folder aplikasi:

~~~bash
cd app
php -S 127.0.0.1:8000
~~~

Buka http://127.0.0.1:8000.

Server bawaan PHP tidak membaca konfigurasi .htaccess. Karena itu, aturan Apache seperti rewrite dan pembatasan akses di .htaccess tidak berlaku. Jangan gunakan metode ini untuk memvalidasi konfigurasi Apache atau sebagai server production.

## 5. Troubleshooting

| Gejala | Pemeriksaan |
|---|---|
| Koneksi database gagal | Pastikan database sudah dibuat/import, host/port/user/password benar, dan MySQL berjalan. |
| Class mysqli atau fungsi mysqli tidak ditemukan | Aktifkan ekstensi mysqli pada PHP yang dipakai Apache, lalu restart Apache. |
| Upload gambar gagal | Periksa izin tulis folder app/assets/img/hadiah untuk user yang menjalankan Apache/PHP. |
| URL atau routing tidak bekerja | Gunakan Apache, aktifkan mod_rewrite, dan pastikan AllowOverride All. PHP built-in server tidak memproses .htaccess. |
| Docker web tidak bisa terhubung ke database | Di dalam Compose, gunakan host db port 3306, bukan localhost. |
| Port 8080/3307 bentrok | Ubah APP_PORT atau mapping port database di compose.yaml, lalu jalankan ulang Compose. |
| File SQL tidak dapat di-import | Periksa versi MySQL/MariaDB, ukuran upload phpMyAdmin, dan pesan error SQL. Untuk Docker, gunakan perintah import CLI di atas. |

## 6. Menjalankan tes

Dari root repository, gunakan PHP CLI:

~~~bash
php tests/servis_rules_test.php
php tests/tagihan_rules_test.php
~~~
