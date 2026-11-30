-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 29 Jul 2025 pada 10.00
-- Versi server: 10.4.24-MariaDB
-- Versi PHP: 8.1.6
SET
  SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

START TRANSACTION;

SET
  time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;

/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;

/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;

/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_fazarphone`
--
-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_jenis_barang`
--
CREATE TABLE
  `tb_jenis_barang` (
    `id` int (11) NOT NULL,
    `nama_jenis` varchar(150) NOT NULL,
    `ket` varchar(150) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_jenis_barang`
--
INSERT INTO
  `tb_jenis_barang` (`id`, `nama_jenis`, `ket`)
VALUES
  (
    1,
    'Sparepart',
    'Komponen dan suku cadang handphone'
  ),
  (2, 'Handphone', 'Smartphone dan feature phone'),
  (3, 'Laptop', 'Laptop dan notebook'),
  (4, 'Aksesoris', 'Aksesoris handphone dan laptop');

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_karyawan`
--
CREATE TABLE
  `tb_karyawan` (
    `id_karyawan` int (11) NOT NULL,
    `nama` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `username` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
    `password` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
    `role` enum ('admin', 'kasir') COLLATE utf8mb4_unicode_ci NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tb_karyawan`
--
INSERT INTO
  `tb_karyawan` (
    `id_karyawan`,
    `nama`,
    `username`,
    `password`,
    `role`
  )
VALUES
  (
    1,
    'Muhammad Miftaf Hidayat',
    'dayat',
    'dayat',
    'admin'
  ),
  (
    2,
    'Rangga Wicaksana',
    'rangga',
    'rangga321',
    'kasir'
  ),
  (3, 'Bima Santoso', 'bima', 'bima456', 'kasir'),
  (4, 'Citra Lestari', 'citra', 'citra789', 'kasir'),
  (
    5,
    'Anindya Prameswari',
    'anindya',
    'anindya101',
    'kasir'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_pelanggan`
--
CREATE TABLE
  `tb_pelanggan` (
    `id_pelanggan` int (11) NOT NULL,
    `nama` varchar(50) NOT NULL,
    `no_telp` varchar(50) NOT NULL,
    `password` varchar(50) NOT NULL,
    `alamat` varchar(100) NOT NULL,
    `point_pelanggan` int (10) NOT NULL,
    `role` varchar(50) NOT NULL DEFAULT 'pelanggan'
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_pelanggan`
--
INSERT INTO
  `tb_pelanggan` (
    `id_pelanggan`,
    `nama`,
    `no_telp`,
    `password`,
    `alamat`,
    `point_pelanggan`,
    `role`
  )
VALUES
  (
    1,
    'Zulfan Rahman',
    '08123456789',
    '123',
    'Jl. Jaksa No. 123, Jakarta Pusat',
    350,
    'pelanggan'
  ),
  (
    2,
    'Andi Wijaya',
    '08234567890',
    'andi123',
    'Jl. Sudirman No. 45, Jakarta Selatan',
    107,
    'pelanggan'
  ),
  (
    3,
    'Sari Indah',
    '08345678901',
    'sari456',
    'Jl. Thamrin No. 67, Jakarta Pusat',
    69,
    'pelanggan'
  ),
  (
    4,
    'Budi Santoso',
    '08456789012',
    'budi789',
    'Jl. Gatot Subroto No. 89, Jakarta Selatan',
    22,
    'pelanggan'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_vendor`
--
CREATE TABLE
  `tb_vendor` (
    `id_vendor` int (11) NOT NULL,
    `nama_vendor` varchar(70) NOT NULL,
    `alamat` varchar(150) NOT NULL,
    `no_telp` varchar(30) NOT NULL,
    `email` varchar(50) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Dumping data untuk tabel `tb_vendor`
--
INSERT INTO
  `tb_vendor` (
    `id_vendor`,
    `nama_vendor`,
    `alamat`,
    `no_telp`,
    `email`
  )
VALUES
  (
    1,
    'PT. Apple Indonesia',
    'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan',
    '021-5551234',
    'contact@apple.co.id'
  ),
  (
    2,
    'CV. Samsung Electronics',
    'Jl. TB Simatupang Kav. 88, Jakarta Selatan',
    '021-5552345',
    'info@samsung.co.id'
  ),
  (
    3,
    'PT. Xiaomi Technology',
    'Jl. Casablanca Raya Kav. 88, Jakarta Selatan',
    '021-5553456',
    'support@mi.co.id'
  ),
  (
    4,
    'PT. Oppo Indonesia',
    'Jl. Rasuna Said Kav. C5, Jakarta Selatan',
    '021-5554567',
    'cs@oppo.co.id'
  ),
  (
    5,
    'CV. Vivo Mobile',
    'Jl. Kuningan Barat No. 8, Jakarta Selatan',
    '021-5555678',
    'info@vivo.co.id'
  ),
  (
    6,
    'PT. Realme Indonesia',
    'Jl. Mega Kuningan Lot 8.7, Jakarta Selatan',
    '021-5556789',
    'contact@realme.com'
  ),
  (
    7,
    'CV. Lenovo Computer',
    'Jl. Jend. Gatot Subroto Kav. 53, Jakarta Selatan',
    '021-5557890',
    'support@lenovo.co.id'
  ),
  (
    8,
    'PT. Asus Indonesia',
    'Jl. Boulevard Raya Blok LC6 No. 8, Jakarta Utara',
    '021-5558901',
    'info@asus.co.id'
  ),
  (
    9,
    'UD. Sparepart Central',
    'Jl. Mangga Dua Raya No. 123, Jakarta Utara',
    '021-6543210',
    'order@sparepartcentral.com'
  ),
  (
    10,
    'Toko Aksesoris Global',
    'Jl. ITC Roxy Mas Blok A1-12, Jakarta Pusat',
    '021-6547890',
    'sales@aksesorisglobal.com'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_barang`
--
CREATE TABLE
  `tb_barang` (
    `id_barang` int (11) NOT NULL,
    `kode_barang` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
    `nama_barang` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `id_jenis` int (11) NOT NULL,
    `point_barang` int (10) NOT NULL,
    `deskripsi_barang` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `harga_beli` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
    `harga_jual` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
    `stok_barang` int (30) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tb_barang`
--
INSERT INTO
  `tb_barang` (
    `id_barang`,
    `kode_barang`,
    `nama_barang`,
    `id_jenis`,
    `point_barang`,
    `deskripsi_barang`,
    `harga_beli`,
    `harga_jual`,
    `stok_barang`
  )
VALUES
  -- Handphone (id_jenis = 2) - 25 items
  (
    1,
    'HDP-0001',
    'iPhone 14 Pro Max 128GB',
    2,
    175,
    'iPhone 14 Pro Max warna Deep Purple 128GB',
    '15000000',
    '17500000',
    5
  ),
  (
    2,
    'HDP-0002',
    'iPhone 14 Pro 128GB',
    2,
    155,
    'iPhone 14 Pro warna Space Black 128GB',
    '13000000',
    '15500000',
    8
  ),
  (
    3,
    'HDP-0003',
    'iPhone 14 128GB',
    2,
    125,
    'iPhone 14 warna Blue 128GB',
    '10500000',
    '12500000',
    12
  ),
  (
    4,
    'HDP-0004',
    'iPhone 13 128GB',
    2,
    95,
    'iPhone 13 warna Pink 128GB',
    '8000000',
    '9500000',
    15
  ),
  (
    5,
    'HDP-0005',
    'iPhone SE 3rd Gen 64GB',
    2,
    55,
    'iPhone SE 3rd Generation warna Midnight 64GB',
    '4500000',
    '5500000',
    10
  ),
  (
    6,
    'HDP-0006',
    'Samsung Galaxy S23 Ultra 256GB',
    2,
    150,
    'Samsung Galaxy S23 Ultra 256GB warna Phantom Black',
    '13000000',
    '15000000',
    8
  ),
  (
    7,
    'HDP-0007',
    'Samsung Galaxy S23 128GB',
    2,
    110,
    'Samsung Galaxy S23 128GB warna Lavender',
    '9200000',
    '11000000',
    12
  ),
  (
    8,
    'HDP-0008',
    'Samsung Galaxy A54 5G 128GB',
    2,
    45,
    'Samsung Galaxy A54 5G 128GB warna Awesome Blue',
    '3800000',
    '4500000',
    20
  ),
  (
    9,
    'HDP-0009',
    'Samsung Galaxy A34 5G 128GB',
    2,
    35,
    'Samsung Galaxy A34 5G 128GB warna Awesome Silver',
    '2800000',
    '3500000',
    18
  ),
  (
    10,
    'HDP-0010',
    'Samsung Galaxy A14 64GB',
    2,
    18,
    'Samsung Galaxy A14 64GB warna Black',
    '1400000',
    '1800000',
    25
  ),
  (
    11,
    'HDP-0011',
    'Xiaomi 13 Pro 256GB',
    2,
    75,
    'Xiaomi 13 Pro 256GB warna Ceramic Black',
    '6200000',
    '7500000',
    6
  ),
  (
    12,
    'HDP-0012',
    'Xiaomi 13 128GB',
    2,
    62,
    'Xiaomi 13 128GB warna Flora Green',
    '5100000',
    '6200000',
    10
  ),
  (
    13,
    'HDP-0013',
    'Xiaomi Redmi 12 4/128GB',
    2,
    22,
    'Xiaomi Redmi 12 4GB RAM 128GB Storage warna Sky Blue',
    '1800000',
    '2200000',
    30
  ),
  (
    14,
    'HDP-0014',
    'POCO X5 Pro 5G 256GB',
    2,
    42,
    'POCO X5 Pro 5G 256GB warna Horizon Blue',
    '3400000',
    '4200000',
    15
  ),
  (
    15,
    'HDP-0015',
    'Redmi Note 12 Pro 5G 128GB',
    2,
    32,
    'Redmi Note 12 Pro 5G 128GB warna Glacier Blue',
    '2600000',
    '3200000',
    22
  ),
  (
    16,
    'HDP-0016',
    'OPPO Reno 11 Pro 5G 256GB',
    2,
    80,
    'OPPO Reno 11 Pro 5G 256GB warna Rock Grey',
    '6500000',
    '8000000',
    8
  ),
  (
    17,
    'HDP-0017',
    'OPPO A78 5G 128GB',
    2,
    25,
    'OPPO A78 5G 128GB warna Glowing Blue',
    '2000000',
    '2500000',
    28
  ),
  (
    18,
    'HDP-0018',
    'Vivo V29 5G 256GB',
    2,
    65,
    'Vivo V29 5G 256GB warna Himalaya Blue',
    '5200000',
    '6500000',
    12
  ),
  (
    19,
    'HDP-0019',
    'Vivo Y27 4G 128GB',
    2,
    20,
    'Vivo Y27 4G 128GB warna Garden Green',
    '1600000',
    '2000000',
    32
  ),
  (
    20,
    'HDP-0020',
    'Vivo Y16 64GB',
    2,
    15,
    'Vivo Y16 64GB warna Drizzling Gold',
    '1200000',
    '1500000',
    35
  ),
  (
    21,
    'HDP-0021',
    'Realme GT 3 240W 256GB',
    2,
    85,
    'Realme GT 3 240W 256GB warna Pulse White',
    '7000000',
    '8500000',
    5
  ),
  (
    22,
    'HDP-0022',
    'Realme 11 Pro+ 5G 256GB',
    2,
    52,
    'Realme 11 Pro+ 5G 256GB warna Sunrise Beige',
    '4200000',
    '5200000',
    14
  ),
  (
    23,
    'HDP-0023',
    'Realme C55 128GB',
    2,
    18,
    'Realme C55 128GB warna Rainy Night',
    '1400000',
    '1800000',
    40
  ),
  (
    24,
    'HDP-0024',
    'Realme C35 64GB',
    2,
    12,
    'Realme C35 64GB warna Glowing Green',
    '900000',
    '1200000',
    45
  ),
  (
    25,
    'HDP-0025',
    'Realme C30s 32GB',
    2,
    8,
    'Realme C30s 32GB warna Stripe Blue',
    '600000',
    '800000',
    50
  ),
  -- Laptop (id_jenis = 3) - 25 items
  (
    26,
    'LPT-0001',
    'MacBook Air M2 256GB',
    3,
    125,
    'MacBook Air M2 Chip 8GB RAM 256GB SSD warna Midnight',
    '12500000',
    '12500000',
    4
  ),
  (
    27,
    'LPT-0002',
    'MacBook Pro M2 Pro 512GB',
    3,
    250,
    'MacBook Pro M2 Pro 16GB RAM 512GB SSD 14 inch warna Space Grey',
    '25000000',
    '25000000',
    2
  ),
  (
    28,
    'LPT-0003',
    'ASUS VivoBook 15 i5',
    3,
    85,
    'ASUS VivoBook 15 Intel i5-1235U 8GB RAM 512GB SSD',
    '7500000',
    '8500000',
    8
  ),
  (
    29,
    'LPT-0004',
    'ASUS ZenBook 14 i7',
    3,
    135,
    'ASUS ZenBook 14 Intel i7-1165G7 16GB RAM 512GB SSD',
    '11200000',
    '13500000',
    6
  ),
  (
    30,
    'LPT-0005',
    'ASUS ROG Strix G15',
    3,
    185,
    'ASUS ROG Strix G15 AMD Ryzen 7 16GB RAM 1TB SSD RTX 3060',
    '15500000',
    '18500000',
    3
  ),
  (
    31,
    'LPT-0006',
    'Lenovo IdeaPad 3 i5',
    3,
    75,
    'Lenovo IdeaPad 3 Intel i5-1135G7 8GB RAM 512GB SSD',
    '6200000',
    '7500000',
    10
  ),
  (
    32,
    'LPT-0007',
    'Lenovo Legion 5 Pro',
    3,
    155,
    'Lenovo Legion 5 Pro AMD Ryzen 7 16GB RAM 1TB SSD RTX 3070',
    '12800000',
    '15500000',
    4
  ),
  (
    33,
    'LPT-0008',
    'Lenovo ThinkPad E14',
    3,
    95,
    'Lenovo ThinkPad E14 Intel i5-1135G7 8GB RAM 256GB SSD',
    '7800000',
    '9500000',
    7
  ),
  (
    34,
    'LPT-0009',
    'Lenovo Yoga Slim 7',
    3,
    115,
    'Lenovo Yoga Slim 7 AMD Ryzen 7 16GB RAM 512GB SSD',
    '9500000',
    '11500000',
    5
  ),
  (
    35,
    'LPT-0010',
    'Lenovo IdeaPad 5 Pro',
    3,
    105,
    'Lenovo IdeaPad 5 Pro Intel i7-1165G7 16GB RAM 512GB SSD',
    '8700000',
    '10500000',
    6
  ),
  (
    36,
    'LPT-0011',
    'ASUS TUF Gaming A15',
    3,
    125,
    'ASUS TUF Gaming A15 AMD Ryzen 5 8GB RAM 512GB SSD GTX 1650',
    '10200000',
    '12500000',
    5
  ),
  (
    37,
    'LPT-0012',
    'ASUS VivoBook S14',
    3,
    65,
    'ASUS VivoBook S14 Intel i3-1115G4 4GB RAM 256GB SSD',
    '5200000',
    '6500000',
    12
  ),
  (
    38,
    'LPT-0013',
    'ASUS X415EA i3',
    3,
    45,
    'ASUS X415EA Intel i3-1115G4 4GB RAM 256GB SSD',
    '3600000',
    '4500000',
    15
  ),
  (
    39,
    'LPT-0014',
    'Lenovo V14 G2 AMD',
    3,
    55,
    'Lenovo V14 G2 AMD Ryzen 3 4GB RAM 256GB SSD',
    '4400000',
    '5500000',
    10
  ),
  (
    40,
    'LPT-0015',
    'Lenovo V15 G2 Intel',
    3,
    42,
    'Lenovo V15 G2 Intel i3-1115G4 4GB RAM 256GB SSD',
    '3300000',
    '4200000',
    12
  ),
  (
    41,
    'LPT-0016',
    'ASUS ExpertBook B1',
    3,
    58,
    'ASUS ExpertBook B1 Intel i3-1115G4 4GB RAM 256GB SSD',
    '4600000',
    '5800000',
    8
  ),
  (
    42,
    'LPT-0017',
    'Lenovo IdeaPad 1 14"',
    3,
    38,
    'Lenovo IdeaPad 1 AMD 3020e 4GB RAM 256GB SSD',
    '3000000',
    '3800000',
    18
  ),
  (
    43,
    'LPT-0018',
    'ASUS BR1100CKA',
    3,
    52,
    'ASUS BR1100CKA Intel Celeron 4GB RAM 128GB eMMC',
    '4100000',
    '5200000',
    10
  ),
  (
    44,
    'LPT-0019',
    'Lenovo IdeaPad Duet 3',
    3,
    35,
    'Lenovo IdeaPad Duet 3 Chromebook Snapdragon 4GB RAM 64GB',
    '2800000',
    '3500000',
    15
  ),
  (
    45,
    'LPT-0020',
    'ASUS E410MA Celeron',
    3,
    32,
    'ASUS E410MA Intel Celeron N4020 4GB RAM 256GB SSD',
    '2500000',
    '3200000',
    20
  ),
  (
    46,
    'LPT-0021',
    'Lenovo IdeaPad Slim 1',
    3,
    28,
    'Lenovo IdeaPad Slim 1 AMD A4-9120e 4GB RAM 64GB eMMC',
    '2200000',
    '2800000',
    22
  ),
  (
    47,
    'LPT-0022',
    'ASUS L203MA',
    3,
    25,
    'ASUS L203MA Intel Celeron N4000 4GB RAM 64GB eMMC',
    '1900000',
    '2500000',
    25
  ),
  (
    48,
    'LPT-0023',
    'Lenovo IdeaPad S145',
    3,
    48,
    'Lenovo IdeaPad S145 Intel i3-1005G1 4GB RAM 256GB SSD',
    '3800000',
    '4800000',
    12
  ),
  (
    49,
    'LPT-0024',
    'ASUS X441BA AMD',
    3,
    35,
    'ASUS X441BA AMD A4-9125 4GB RAM 256GB SSD',
    '2800000',
    '3500000',
    15
  ),
  (
    50,
    'LPT-0025',
    'Lenovo IdeaPad 320S',
    3,
    42,
    'Lenovo IdeaPad 320S Intel i3-7100U 4GB RAM 1TB HDD',
    '3300000',
    '4200000',
    8
  ),
  -- Sparepart (id_jenis = 1) - 25 items
  (
    51,
    'SPT-0001',
    'LCD iPhone 14 Pro Max',
    1,
    15,
    'LCD OLED Original untuk iPhone 14 Pro Max',
    '1200000',
    '1500000',
    8
  ),
  (
    52,
    'SPT-0002',
    'LCD iPhone 14 Pro',
    1,
    13,
    'LCD OLED Original untuk iPhone 14 Pro',
    '1050000',
    '1300000',
    10
  ),
  (
    53,
    'SPT-0003',
    'LCD iPhone 14',
    1,
    10,
    'LCD OLED Original untuk iPhone 14',
    '850000',
    '1000000',
    15
  ),
  (
    54,
    'SPT-0004',
    'LCD iPhone 13',
    1,
    12,
    'LCD OLED Original untuk iPhone 13',
    '800000',
    '1200000',
    12
  ),
  (
    55,
    'SPT-0005',
    'LCD iPhone SE 3rd Gen',
    1,
    6,
    'LCD Original untuk iPhone SE 3rd Generation',
    '450000',
    '600000',
    20
  ),
  (
    56,
    'SPT-0006',
    'Baterai iPhone 14 Pro Max',
    1,
    8,
    'Baterai Original iPhone 14 Pro Max 4323mAh',
    '650000',
    '800000',
    15
  ),
  (
    57,
    'SPT-0007',
    'Baterai iPhone 14',
    1,
    6,
    'Baterai Original iPhone 14 3279mAh',
    '500000',
    '600000',
    18
  ),
  (
    58,
    'SPT-0008',
    'Baterai iPhone 13',
    1,
    5,
    'Baterai Original iPhone 13 3240mAh',
    '450000',
    '500000',
    22
  ),
  (
    59,
    'SPT-0009',
    'LCD Samsung S23 Ultra',
    1,
    18,
    'LCD AMOLED Original Samsung Galaxy S23 Ultra',
    '1500000',
    '1800000',
    6
  ),
  (
    60,
    'SPT-0010',
    'LCD Samsung S23',
    1,
    14,
    'LCD AMOLED Original Samsung Galaxy S23',
    '1150000',
    '1400000',
    8
  ),
  (
    61,
    'SPT-0011',
    'LCD Samsung A54 5G',
    1,
    8,
    'LCD AMOLED Original Samsung Galaxy A54 5G',
    '650000',
    '800000',
    12
  ),
  (
    62,
    'SPT-0012',
    'LCD Samsung A34 5G',
    1,
    6,
    'LCD AMOLED Original Samsung Galaxy A34 5G',
    '500000',
    '600000',
    15
  ),
  (
    63,
    'SPT-0013',
    'Baterai Samsung S23 Ultra',
    1,
    6,
    'Baterai Original Samsung Galaxy S23 Ultra 5000mAh',
    '450000',
    '600000',
    10
  ),
  (
    64,
    'SPT-0014',
    'Baterai Samsung S23',
    1,
    5,
    'Baterai Original Samsung Galaxy S23 3900mAh',
    '400000',
    '500000',
    12
  ),
  (
    65,
    'SPT-0015',
    'Baterai Samsung A54',
    1,
    4,
    'Baterai Original Samsung Galaxy A54 5000mAh',
    '350000',
    '400000',
    18
  ),
  (
    66,
    'SPT-0016',
    'LCD Xiaomi 13 Pro',
    1,
    10,
    'LCD AMOLED Original Xiaomi 13 Pro',
    '800000',
    '1000000',
    8
  ),
  (
    67,
    'SPT-0017',
    'LCD Xiaomi Redmi 12',
    1,
    4,
    'LCD IPS Original Xiaomi Redmi 12',
    '300000',
    '400000',
    20
  ),
  (
    68,
    'SPT-0018',
    'Baterai Xiaomi 13 Pro',
    1,
    5,
    'Baterai Original Xiaomi 13 Pro 4820mAh',
    '400000',
    '500000',
    15
  ),
  (
    69,
    'SPT-0019',
    'Baterai Xiaomi Redmi 12',
    1,
    3,
    'Baterai Original Xiaomi Redmi 12 5000mAh',
    '250000',
    '300000',
    25
  ),
  (
    70,
    'SPT-0020',
    'LCD OPPO Reno 11 Pro',
    1,
    12,
    'LCD AMOLED Original OPPO Reno 11 Pro',
    '950000',
    '1200000',
    6
  ),
  (
    71,
    'SPT-0021',
    'Baterai OPPO Reno 11 Pro',
    1,
    5,
    'Baterai Original OPPO Reno 11 Pro 4700mAh',
    '420000',
    '500000',
    12
  ),
  (
    72,
    'SPT-0022',
    'LCD Vivo V29 5G',
    1,
    8,
    'LCD AMOLED Original Vivo V29 5G',
    '650000',
    '800000',
    10
  ),
  (
    73,
    'SPT-0023',
    'Baterai Vivo V29',
    1,
    4,
    'Baterai Original Vivo V29 4600mAh',
    '350000',
    '400000',
    15
  ),
  (
    74,
    'SPT-0024',
    'LCD Realme GT 3',
    1,
    10,
    'LCD AMOLED Original Realme GT 3 240W',
    '850000',
    '1000000',
    8
  ),
  (
    75,
    'SPT-0025',
    'Baterai Realme GT 3',
    1,
    5,
    'Baterai Original Realme GT 3 4600mAh',
    '400000',
    '500000',
    12
  ),
  -- Aksesoris (id_jenis = 4) - 25 items
  (
    76,
    'AKS-0001',
    'Case iPhone 14 Pro Max Silikon',
    4,
    1,
    'Case silikon premium untuk iPhone 14 Pro Max',
    '80000',
    '100000',
    30
  ),
  (
    77,
    'AKS-0002',
    'Case iPhone 14 Silikon',
    4,
    0,
    'Case silikon premium untuk iPhone 14',
    '70000',
    '85000',
    35
  ),
  (
    78,
    'AKS-0003',
    'Case iPhone 13 Silikon',
    4,
    0,
    'Case silikon premium untuk iPhone 13',
    '65000',
    '80000',
    40
  ),
  (
    79,
    'AKS-0004',
    'Case Samsung S23 Ultra Silikon',
    4,
    0,
    'Case silikon premium untuk Samsung Galaxy S23 Ultra',
    '75000',
    '90000',
    32
  ),
  (
    80,
    'AKS-0005',
    'Case Samsung S23 Silikon',
    4,
    0,
    'Case silikon premium untuk Samsung Galaxy S23',
    '65000',
    '80000',
    38
  ),
  (
    81,
    'AKS-0006',
    'Case Xiaomi Redmi 12 Silikon',
    4,
    0,
    'Case silikon premium untuk Xiaomi Redmi 12',
    '40000',
    '50000',
    0
  ),
  (
    82,
    'AKS-0007',
    'Tempered Glass iPhone 14 Pro Max',
    4,
    1,
    'Tempered glass premium 9H untuk iPhone 14 Pro Max',
    '120000',
    '150000',
    25
  ),
  (
    83,
    'AKS-0008',
    'Tempered Glass iPhone 14',
    4,
    1,
    'Tempered glass premium 9H untuk iPhone 14',
    '100000',
    '125000',
    30
  ),
  (
    84,
    'AKS-0009',
    'Tempered Glass Samsung S23 Ultra',
    4,
    1,
    'Tempered glass premium 9H untuk Samsung Galaxy S23 Ultra',
    '110000',
    '135000',
    28
  ),
  (
    85,
    'AKS-0010',
    'Tempered Glass Xiaomi Redmi 12',
    4,
    0,
    'Tempered glass premium 9H untuk Xiaomi Redmi 12',
    '60000',
    '75000',
    40
  ),
  (
    86,
    'AKS-0011',
    'Charger Type-C 33W Fast',
    4,
    1,
    'Charger Type-C 33W fast charging universal',
    '120000',
    '150000',
    25
  ),
  (
    87,
    'AKS-0012',
    'Charger Type-C 65W Super Fast',
    4,
    2,
    'Charger Type-C 65W super fast charging',
    '180000',
    '220000',
    20
  ),
  (
    88,
    'AKS-0013',
    'Charger Lightning iPhone',
    4,
    1,
    'Charger Lightning original untuk iPhone',
    '150000',
    '180000',
    22
  ),
  (
    89,
    'AKS-0014',
    'Wireless Charger 15W',
    4,
    2,
    'Wireless charger 15W fast charging',
    '200000',
    '250000',
    18
  ),
  (
    90,
    'AKS-0015',
    'Kabel Type-C 1 Meter',
    4,
    0,
    'Kabel Type-C premium 1 meter fast charging',
    '50000',
    '75000',
    50
  ),
  (
    91,
    'AKS-0016',
    'Kabel Lightning 1 Meter',
    4,
    1,
    'Kabel Lightning original 1 meter untuk iPhone',
    '80000',
    '100000',
    35
  ),
  (
    92,
    'AKS-0017',
    'Power Bank 10000mAh',
    4,
    2,
    'Power bank 10000mAh fast charging dual USB',
    '150000',
    '200000',
    30
  ),
  (
    93,
    'AKS-0018',
    'Power Bank 20000mAh',
    4,
    3,
    'Power bank 20000mAh fast charging triple port',
    '220000',
    '280000',
    20
  ),
  (
    94,
    'AKS-0019',
    'Earphone Bluetooth TWS',
    4,
    2,
    'Earphone bluetooth TWS dengan charging case',
    '180000',
    '230000',
    25
  ),
  (
    95,
    'AKS-0020',
    'Earphone Wired 3.5mm',
    4,
    1,
    'Earphone wired premium dengan mic',
    '60000',
    '80000',
    40
  ),
  (
    96,
    'AKS-0021',
    'Speaker Bluetooth Mini',
    4,
    2,
    'Speaker bluetooth mini portable waterproof',
    '150000',
    '200000',
    22
  ),
  (
    97,
    'AKS-0022',
    'Car Phone Holder',
    4,
    1,
    'Car phone holder magnetic universal',
    '80000',
    '100000',
    35
  ),
  (
    98,
    'AKS-0023',
    'Desktop Phone Stand',
    4,
    1,
    'Desktop phone stand adjustable aluminium',
    '120000',
    '150000',
    28
  ),
  (
    99,
    'AKS-0024',
    'Phone Lanyard Strap',
    4,
    1,
    'Phone lanyard strap adjustable premium',
    '40000',
    '50000',
    60
  ),
  (
    100,
    'AKS-0025',
    'Phone Ring Holder',
    4,
    1,
    'Phone ring holder 360 degree rotation',
    '30000',
    '40000',
    80
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_barang_masuk`
--
CREATE TABLE
  `tb_barang_masuk` (
    `bm_kode` varchar(100) NOT NULL,
    `id_barang_masuk` int (11) NOT NULL,
    `id_vendor` int (100) NOT NULL,
    `total_masuk` varchar(100) NOT NULL,
    `total_harga` varchar(100) NOT NULL,
    `tanggal` date NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_barang_masuk`
--
INSERT INTO
  `tb_barang_masuk` (
    `bm_kode`,
    `id_barang_masuk`,
    `id_vendor`,
    `total_masuk`,
    `total_harga`,
    `tanggal`
  )
VALUES
  (
    'BM-20250720-001',
    1,
    1,
    '364',
    '547600000',
    '2025-07-20'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250721-002',
    2,
    2,
    '251',
    '574800000',
    '2025-07-21'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250722-003',
    3,
    3,
    '103',
    '248600000',
    '2025-07-22'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250723-004',
    4,
    4,
    '54',
    '69500000',
    '2025-07-23'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250724-005',
    5,
    5,
    '94',
    '83200000',
    '2025-07-24'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250725-006',
    6,
    6,
    '149',
    '71400000',
    '2025-07-25'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250726-007',
    7,
    7,
    '129',
    '298500000',
    '2025-07-26'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250727-008',
    8,
    8,
    '100',
    '93300000',
    '2025-07-27'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250728-009',
    9,
    9,
    '95',
    '94250000',
    '2025-07-28'
  ), -- Total jumlah dan harga disesuaikan dengan detail di bawah
  (
    'BM-20250729-010',
    10,
    10,
    '728',
    '78000000',
    '2025-07-29'
  );

-- Total jumlah dan harga disesuaikan dengan detail di bawah
-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_bm_detail`
--
CREATE TABLE
  `tb_bm_detail` (
    `id_bm_detail` int (11) NOT NULL,
    `id_barang_masuk` int (50) NOT NULL,
    `id_barang` int (50) NOT NULL,
    `harga_total` varchar(150) NOT NULL,
    `jumlah` varchar(150) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_bm_detail`
--
INSERT INTO
  `tb_bm_detail` (
    `id_bm_detail`,
    `id_barang_masuk`,
    `id_barang`,
    `harga_total`,
    `jumlah`
  )
VALUES
  -- Apple products from vendor 1 (BM-20250720-001) - Fixed to match tb_barang stock
  (1, 1, 1, '75000000', '5'), -- iPhone 14 Pro Max: 5 units (matches stock)
  (2, 1, 2, '104000000', '8'), -- iPhone 14 Pro: 8 units (matches stock)  
  (3, 1, 3, '126000000', '12'), -- iPhone 14: 12 units (matches stock)
  (4, 1, 4, '120000000', '15'), -- iPhone 13: 15 units (matches stock)
  (5, 1, 5, '45000000', '10'), -- iPhone SE 3rd Gen: 10 units (matches stock)
  (6, 1, 26, '50000000', '4'), -- MacBook Air M2: 4 units (matches stock)
  (7, 1, 27, '50000000', '2'), -- MacBook Pro M2: 2 units (matches stock)
  (8, 1, 51, '9600000', '8'), -- LCD iPhone 14 Pro Max: 8 units (matches stock)
  (9, 1, 52, '10500000', '10'), -- LCD iPhone 14 Pro: 10 units (matches stock)
  (10, 1, 53, '12750000', '15'), -- LCD iPhone 14: 15 units (matches stock)
  (11, 1, 54, '9600000', '12'), -- LCD iPhone 13: 12 units (matches stock)
  (12, 1, 55, '9000000', '20'), -- LCD iPhone SE 3rd Gen: 20 units (matches stock)
  (13, 1, 56, '9750000', '15'), -- Baterai iPhone 14 Pro Max: 15 units (matches stock)
  (14, 1, 57, '9000000', '18'), -- Baterai iPhone 14: 18 units (matches stock)
  (15, 1, 58, '9900000', '22'), -- Baterai iPhone 13: 22 units (matches stock)
  (16, 1, 76, '2400000', '30'), -- Case iPhone 14 Pro Max: 30 units (matches stock)
  (17, 1, 77, '2450000', '35'), -- Case iPhone 14: 35 units (matches stock)
  (18, 1, 78, '2600000', '40'), -- Case iPhone 13: 40 units (matches stock)
  (19, 1, 82, '3000000', '25'), -- Tempered Glass iPhone 14 Pro Max: 25 units (matches stock)
  (20, 1, 83, '3000000', '30'), -- Tempered Glass iPhone 14: 30 units (matches stock)
  (21, 1, 88, '3300000', '22'), -- Charger Lightning iPhone: 22 units (matches stock)
  (22, 1, 91, '2800000', '35'), -- Kabel Lightning 1 Meter: 35 units (matches stock)
  -- Samsung products from vendor 2 (BM-20250721-002) - Fixed to match tb_barang stock
  (23, 2, 6, '104000000', '8'), -- Samsung Galaxy S23 Ultra: 8 units (matches stock)
  (24, 2, 7, '110400000', '12'), -- Samsung Galaxy S23: 12 units (matches stock)
  (25, 2, 8, '76000000', '20'), -- Samsung Galaxy A54 5G: 20 units (matches stock)
  (26, 2, 9, '50400000', '18'), -- Samsung Galaxy A34 5G: 18 units (matches stock)
  (27, 2, 10, '35000000', '25'), -- Samsung Galaxy A14: 25 units (matches stock)
  (28, 2, 59, '9000000', '6'), -- LCD Samsung S23 Ultra: 6 units (matches stock)
  (29, 2, 60, '9200000', '8'), -- LCD Samsung S23: 8 units (matches stock)
  (30, 2, 61, '7800000', '12'), -- LCD Samsung A54 5G: 12 units (matches stock)
  (31, 2, 62, '7500000', '15'), -- LCD Samsung A34 5G: 15 units (matches stock)
  (32, 2, 63, '4500000', '10'), -- Baterai Samsung S23 Ultra: 10 units (matches stock)
  (33, 2, 64, '4800000', '12'), -- Baterai Samsung S23: 12 units (matches stock)
  (34, 2, 65, '6300000', '18'), -- Baterai Samsung A54: 18 units (matches stock)
  (35, 2, 79, '2400000', '32'), -- Case Samsung S23 Ultra: 32 units (matches stock)
  (36, 2, 80, '2470000', '38'), -- Case Samsung S23: 38 units (matches stock)
  (37, 2, 84, '3080000', '28'), -- Tempered Glass Samsung S23 Ultra: 28 units (matches stock)
  -- Xiaomi products from vendor 3 (BM-20250722-003)
  (38, 3, 11, '37200000', '6'),
  (39, 3, 12, '51000000', '10'),
  (40, 3, 13, '54000000', '30'),
  (41, 3, 14, '51000000', '15'),
  (42, 3, 15, '57200000', '22'),
  (43, 3, 66, '6400000', '8'),
  (44, 3, 67, '6000000', '20'),
  (45, 3, 68, '6000000', '15'),
  (46, 3, 69, '6250000', '25'),
  (47, 3, 81, '200000', '5'),
  (48, 3, 85, '240000', '4'),
  -- OPPO products from vendor 4 (BM-20250723-004)
  (49, 4, 16, '52000000', '8'),
  (50, 4, 17, '56000000', '28'),
  (51, 4, 70, '5700000', '6'),
  (52, 4, 71, '5040000', '12'),
  -- Vivo products from vendor 5 (BM-20250724-005)
  (53, 5, 18, '62400000', '12'),
  (54, 5, 19, '51200000', '32'),
  (55, 5, 20, '42000000', '35'),
  (56, 5, 72, '6500000', '10'),
  (57, 5, 73, '5250000', '15'),
  -- Realme products from vendor 6 (BM-20250725-006)
  (58, 6, 21, '35000000', '5'),
  (59, 6, 22, '58800000', '14'),
  (60, 6, 23, '56000000', '40'),
  (61, 6, 24, '40500000', '45'),
  (62, 6, 25, '30000000', '50'),
  (63, 6, 74, '6800000', '8'),
  (64, 6, 75, '4800000', '12'),
  -- Lenovo products from vendor 7 (BM-20250726-007)
  (65, 7, 31, '62000000', '10'),
  (66, 7, 32, '51200000', '4'),
  (67, 7, 33, '54600000', '7'),
  (68, 7, 34, '47500000', '5'),
  (69, 7, 35, '52200000', '6'),
  (70, 7, 39, '44000000', '10'),
  (71, 7, 40, '39600000', '12'),
  (72, 7, 42, '54000000', '18'),
  (73, 7, 44, '42000000', '15'),
  (74, 7, 46, '48400000', '22'),
  (75, 7, 48, '45600000', '12'),
  (76, 7, 50, '26400000', '8'),
  -- ASUS products from vendor 8 (BM-20250727-008)
  (77, 8, 28, '67200000', '8'),
  (78, 8, 29, '67200000', '6'),
  (79, 8, 30, '46500000', '3'),
  (80, 8, 36, '51000000', '5'),
  (81, 8, 37, '62400000', '12'),
  (82, 8, 38, '54000000', '15'),
  (83, 8, 41, '36800000', '8'),
  (84, 8, 43, '41000000', '10'),
  (85, 8, 45, '50000000', '20'),
  (86, 8, 47, '47500000', '25'),
  (87, 8, 49, '42000000', '15'),
  -- Sparepart from vendor 9 (BM-20250728-009)
  (88, 9, 51, '6000000', '5'),
  (89, 9, 52, '4200000', '4'),
  (90, 9, 53, '2550000', '3'),
  (91, 9, 54, '2400000', '3'),
  (92, 9, 55, '900000', '2'),
  (93, 9, 56, '1950000', '3'),
  (94, 9, 57, '1000000', '2'),
  (95, 9, 58, '1350000', '3'),
  (96, 9, 59, '1500000', '1'),
  (97, 9, 60, '1150000', '1'),
  (98, 9, 61, '650000', '1'),
  (99, 9, 62, '500000', '1'),
  (100, 9, 63, '450000', '1'),
  (101, 9, 64, '400000', '1'),
  (102, 9, 65, '350000', '1'),
  (103, 9, 66, '800000', '1'),
  (104, 9, 67, '300000', '1'),
  (105, 9, 68, '400000', '1'),
  (106, 9, 69, '250000', '1'),
  (107, 9, 70, '950000', '1'),
  (108, 9, 71, '420000', '1'),
  (109, 9, 72, '650000', '1'),
  (110, 9, 73, '350000', '1'),
  (111, 9, 74, '850000', '1'),
  (112, 9, 75, '400000', '1'),
  -- Accessories from vendor 10 (BM-20250729-010) - Fixed to match tb_barang stock
  (113, 10, 76, '2400000', '30'), -- Case iPhone 14 Pro Max: 30 units × 80000 = 2400000
  (114, 10, 77, '2450000', '35'), -- Case iPhone 14: 35 units × 70000 = 2450000  
  (115, 10, 78, '2600000', '40'), -- Case iPhone 13: 40 units × 65000 = 2600000
  (116, 10, 79, '2400000', '32'), -- Case Samsung S23 Ultra: 32 units × 75000 = 2400000
  (117, 10, 80, '2470000', '38'), -- Case Samsung S23: 38 units × 65000 = 2470000
  (118, 10, 81, '2000000', '50'), -- Case Xiaomi Redmi 12: 50 units × 40000 = 2000000
  (119, 10, 82, '3000000', '25'), -- Tempered Glass iPhone 14 Pro Max: 25 units × 120000 = 3000000
  (120, 10, 83, '3000000', '30'), -- Tempered Glass iPhone 14: 30 units × 100000 = 3000000
  (121, 10, 84, '3080000', '28'), -- Tempered Glass Samsung S23 Ultra: 28 units × 110000 = 3080000
  (122, 10, 85, '2400000', '40'), -- Tempered Glass Xiaomi Redmi 12: 40 units × 60000 = 2400000
  (123, 10, 86, '3000000', '25'), -- Charger Type-C 33W: 25 units × 120000 = 3000000
  (124, 10, 87, '3600000', '20'), -- Charger Type-C 65W: 20 units × 180000 = 3600000
  (125, 10, 88, '3300000', '22'), -- Charger Lightning iPhone: 22 units × 150000 = 3300000
  (126, 10, 89, '3600000', '18'), -- Wireless Charger 15W: 18 units × 200000 = 3600000
  (127, 10, 90, '2500000', '50'), -- Kabel Type-C 1 Meter: 50 units × 50000 = 2500000
  (128, 10, 91, '2800000', '35'), -- Kabel Lightning 1 Meter: 35 units × 80000 = 2800000
  (129, 10, 92, '4500000', '30'), -- Power Bank 10000mAh: 30 units × 150000 = 4500000
  (130, 10, 93, '4400000', '20'), -- Power Bank 20000mAh: 20 units × 220000 = 4400000
  (131, 10, 94, '4500000', '25'), -- Earphone Bluetooth TWS: 25 units × 180000 = 4500000
  (132, 10, 95, '2400000', '40'), -- Earphone Wired 3.5mm: 40 units × 60000 = 2400000
  (133, 10, 96, '3300000', '22'), -- Speaker Bluetooth Mini: 22 units × 150000 = 3300000
  (134, 10, 97, '2800000', '35'), -- Car Phone Holder: 35 units × 80000 = 2800000
  (135, 10, 98, '3360000', '28'), -- Desktop Phone Stand: 28 units × 120000 = 3360000
  (136, 10, 99, '2400000', '60'), -- Phone Lanyard Strap: 60 units × 40000 = 2400000
  (137, 10, 100, '2400000', '80');

-- Phone Ring Holder: 80 units × 30000 = 2400000
-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_penjualan`
--
CREATE TABLE
  `tb_penjualan` (
    `id_penjualan` int (11) NOT NULL,
    `kode_transaksi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
    `id_barang` int (11) NOT NULL,
    `id_karyawan` int (11) NOT NULL,
    `stok_dijual` int (30) NOT NULL,
    `total_bayar` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `tanggal` date NOT NULL,
    `point_total` int (10) NOT NULL,
    `id_pelanggan` int (11) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tb_penjualan`
--
INSERT INTO
  `tb_penjualan` (
    `id_penjualan`,
    `kode_transaksi`,
    `id_barang`,
    `id_karyawan`,
    `stok_dijual`,
    `total_bayar`,
    `tanggal`,
    `point_total`,
    `id_pelanggan`
  )
VALUES
  (
    1,
    'TRX-20250725-001',
    1,
    1,
    1,
    '17500000',
    '2025-07-25',
    175,
    1
  ),
  (
    2,
    'TRX-20250725-002',
    77,
    2,
    2,
    '170000',
    '2025-07-25',
    2,
    2
  ),
  (
    3,
    'TRX-20250726-003',
    6,
    2,
    1,
    '15000000',
    '2025-07-26',
    150,
    1
  ),
  (
    4,
    'TRX-20250726-004',
    86,
    3,
    1,
    '150000',
    '2025-07-26',
    1,
    3
  ),
  (
    5,
    'TRX-20250727-005',
    54,
    1,
    1,
    '1200000',
    '2025-07-27',
    12,
    4
  ),
  (
    6,
    'TRX-20250728-006',
    13,
    2,
    2,
    '4400000',
    '2025-07-28',
    44,
    2
  ),
  (
    7,
    'TRX-20250729-007',
    65,
    3,
    1,
    '400000',
    '2025-07-29',
    4,
    3
  ),
  (
    8,
    'TRX-20250721-008',
    3,
    1,
    1,
    '12500000',
    '2025-07-21',
    125,
    1
  ),
  (
    9,
    'TRX-20250722-009',
    92,
    2,
    1,
    '200000',
    '2025-07-22',
    2,
    2
  ),
  (
    10,
    'TRX-20250723-010',
    18,
    3,
    1,
    '6500000',
    '2025-07-23',
    65,
    3
  ),
  (
    11,
    'TRX-20250724-011',
    28,
    1,
    1,
    '8500000',
    '2025-07-24',
    85,
    4
  ),
  (
    12,
    'TRX-20250720-012',
    81,
    2,
    1,
    '50000',
    '2025-07-20',
    1,
    2
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_perbaikan` (Business Logic: Relasi ke tb_karyawan & tb_pelanggan)
--
CREATE TABLE
  `tb_perbaikan` (
    `id_perbaikan` int (11) NOT NULL,
    `id_karyawan` int (11) NOT NULL,
    `id_pelanggan` int (11) NOT NULL,
    `nama_sparepart` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nama sparepart manual (opsional)',
    `harga_sparepart` decimal(12, 2) DEFAULT 0.00 COMMENT 'Harga sparepart',
    `harga_perbaikan` decimal(12, 2) NOT NULL COMMENT 'Biaya jasa perbaikan',
    `merk_seri_hp` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Merk HP yang diperbaiki',
    `status_perbaikan` enum ('belum', 'selesai') COLLATE utf8mb4_unicode_ci DEFAULT 'belum',
    `tanggal` date NOT NULL,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tb_perbaikan`
--
INSERT INTO
  `tb_perbaikan` (
    `id_perbaikan`,
    `id_karyawan`,
    `id_pelanggan`,
    `nama_sparepart`,
    `harga_sparepart`,
    `harga_perbaikan`,
    `merk_seri_hp`,
    `status_perbaikan`,
    `tanggal`
  )
VALUES
  (
    1,
    1,
    1,
    'LCD Original',
    800000.00,
    1200000.00,
    'iPhone 13 Pro',
    'selesai',
    '2025-07-25'
  ),
  (
    2,
    2,
    2,
    'Baterai Original',
    200000.00,
    400000.00,
    'Samsung A54 5G',
    'selesai',
    '2025-07-26'
  ),
  (
    3,
    3,
    3,
    'LCD + Touch Screen',
    1200000.00,
    1500000.00,
    'iPhone 14 Pro Max',
    'belum',
    '2025-07-27'
  ),
  (
    4,
    1,
    4,
    'Kamera Belakang',
    400000.00,
    600000.00,
    'Samsung S23 Ultra',
    'belum',
    '2025-07-28'
  ),
  (
    5,
    2,
    1,
    'Speaker',
    150000.00,
    1000000.00,
    'Xiaomi 13 Pro',
    'selesai',
    '2025-07-29'
  ),
  (
    6,
    3,
    2,
    'Motherboard',
    1400000.00,
    1800000.00,
    'Samsung S23 Ultra',
    'belum',
    '2025-07-29'
  ),
  (
    7,
    1,
    3,
    'Charging Port',
    100000.00,
    400000.00,
    'Xiaomi Redmi 12',
    'selesai',
    '2025-07-28'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_pengeluaran`
--
CREATE TABLE
  `tb_pengeluaran` (
    `id_pengeluaran` int (11) NOT NULL,
    `id_karyawan` int (11) NOT NULL,
    `keperluan` enum (
      'RESTOK',
      'LOGISTIK',
      'AKOMODASI',
      'LAINNYA',
      'SPAREPART'
    ) COLLATE utf8mb4_unicode_ci NOT NULL,
    `id_opsional` int (11) NOT NULL,
    `num_opsional` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `total_pengeluaran` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `bukti` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `tanggal` date NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tb_pengeluaran`
--
INSERT INTO
  `tb_pengeluaran` (
    `id_pengeluaran`,
    `id_karyawan`,
    `keperluan`,
    `id_opsional`,
    `num_opsional`,
    `deskripsi`,
    `total_pengeluaran`,
    `bukti`,
    `tanggal`
  )
VALUES
  (
    1,
    1,
    'RESTOK',
    1,
    'BM-20250720-001',
    'Pembelian produk Apple iPhone dan MacBook',
    '547600000',
    '2025-07-20-1-BM001-invoice.jpg',
    '2025-07-20'
  ),
  (
    2,
    1,
    'RESTOK',
    2,
    'BM-20250721-002',
    'Pembelian produk Samsung Galaxy series',
    '574800000',
    '2025-07-21-1-BM002-invoice.jpg',
    '2025-07-21'
  ),
  (
    3,
    1,
    'RESTOK',
    3,
    'BM-20250722-003',
    'Pembelian produk Xiaomi dan POCO',
    '248600000',
    '2025-07-22-1-BM003-invoice.jpg',
    '2025-07-22'
  ),
  (
    4,
    2,
    'RESTOK',
    4,
    'BM-20250723-004',
    'Pembelian produk OPPO Reno series',
    '69500000',
    '2025-07-23-2-BM004-invoice.jpg',
    '2025-07-23'
  ),
  (
    5,
    2,
    'RESTOK',
    5,
    'BM-20250724-005',
    'Pembelian produk Vivo V series',
    '83200000',
    '2025-07-24-2-BM005-invoice.jpg',
    '2025-07-24'
  ),
  (
    6,
    3,
    'RESTOK',
    6,
    'BM-20250725-006',
    'Pembelian produk Realme GT series',
    '71400000',
    '2025-07-25-3-BM006-invoice.jpg',
    '2025-07-25'
  ),
  (
    7,
    1,
    'RESTOK',
    7,
    'BM-20250726-007',
    'Pembelian produk laptop Lenovo',
    '298500000',
    '2025-07-26-1-BM007-invoice.jpg',
    '2025-07-26'
  ),
  (
    8,
    1,
    'RESTOK',
    8,
    'BM-20250727-008',
    'Pembelian produk laptop ASUS',
    '93300000',
    '2025-07-27-1-BM008-invoice.jpg',
    '2025-07-27'
  ),
  (
    9,
    2,
    'SPAREPART',
    9,
    'BM-20250728-009',
    'Pembelian sparepart LCD dan baterai',
    '94250000',
    '2025-07-28-2-BM009-invoice.jpg',
    '2025-07-28'
  ),
  (
    10,
    3,
    'RESTOK',
    10,
    'BM-20250729-010',
    'Pembelian aksesoris handphone dan laptop',
    '78000000',
    '2025-07-29-3-BM010-invoice.jpg',
    '2025-07-29'
  ),
  (
    11,
    1,
    'LOGISTIK',
    0,
    '0',
    'Biaya pengiriman barang dari vendor bulan Juli',
    '2500000',
    '2025-07-29-1-LOGISTIK-receipt.jpg',
    '2025-07-29'
  ),
  (
    12,
    5,
    'AKOMODASI',
    0,
    '0',
    'Biaya operasional toko dan listrik bulan Juli',
    '3500000',
    '2025-07-29-5-AKOMODASI-receipt.jpg',
    '2025-07-29'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_return`
--
CREATE TABLE
  `tb_return` (
    `id_return` int (11) NOT NULL,
    `tanggal_return` date NOT NULL,
    `alasan_return` varchar(150) NOT NULL,
    `jumlah_return` int (50) NOT NULL,
    `id_vendor` int (50) NOT NULL,
    `id_barang` int (50) NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_return`
--
INSERT INTO
  `tb_return` (
    `id_return`,
    `tanggal_return`,
    `alasan_return`,
    `jumlah_return`,
    `id_vendor`,
    `id_barang`
  )
VALUES
  (
    1,
    '2025-07-26',
    'LCD iPhone 13 cacat produksi',
    2,
    9,
    54
  ),
  (
    2,
    '2025-07-27',
    'Baterai Samsung A54 tidak berfungsi optimal',
    1,
    9,
    65
  ),
  (
    3,
    '2025-07-28',
    'Case Xiaomi tidak pas dengan handphone',
    3,
    10,
    81
  ),
  (
    4,
    '2025-07-29',
    'Charger Type-C rusak saat pengiriman',
    2,
    10,
    86
  ),
  (
    5,
    '2025-07-25',
    'iPhone 14 Pro bootloop dari pabrik',
    1,
    1,
    2
  ),
  (
    6,
    '2025-07-26',
    'Samsung S23 layar bergaris',
    1,
    2,
    7
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_hadiah`
--
CREATE TABLE
  `tb_hadiah` (
    `id_hadiah` int (11) NOT NULL,
    `nama_hadiah` varchar(255) NOT NULL,
    `gambar_hadiah` varchar(255) DEFAULT NULL,
    `poin_dibutuhkan` int (11) NOT NULL,
    `jumlah_tersedia` int (11) NOT NULL,
    `masa_berlaku` date NOT NULL,
    `status_hadiah` enum ('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif'
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_hadiah`
--
INSERT INTO
  `tb_hadiah` (
    `id_hadiah`,
    `nama_hadiah`,
    `gambar_hadiah`,
    `poin_dibutuhkan`,
    `jumlah_tersedia`,
    `masa_berlaku`,
    `status_hadiah`
  )
VALUES
  (
    1,
    'Powerbank 10000mAh',
    'hadiah_powerbank.jpg',
    100,
    10,
    '2025-12-31',
    'aktif'
  ),
  (
    2,
    'Earphone Bluetooth TWS',
    'hadiah_earphone.jpg',
    150,
    5,
    '2025-12-31',
    'aktif'
  ),
  (
    3,
    'Voucher Diskon 10%',
    'hadiah_voucher.jpg',
    50,
    20,
    '2025-12-31',
    'aktif'
  ),
  (
    4,
    'Case Premium Silikon',
    'hadiah_case.jpg',
    75,
    15,
    '2025-12-31',
    'aktif'
  ),
  (
    5,
    'Tempered Glass Premium',
    'hadiah_tempered.jpg',
    60,
    25,
    '2025-12-31',
    'aktif'
  ),
  (
    6,
    'Charger Fast Charging 33W',
    'hadiah_charger.jpg',
    120,
    8,
    '2025-12-31',
    'aktif'
  );

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_vendor_barang`
--
CREATE TABLE
  `tb_vendor_barang` (
    `id_vendor_barang` int (11) NOT NULL,
    `id_vendor` int (11) NOT NULL,
    `id_barang` int (11) NOT NULL,
    `harga_vendor` int (11) NOT NULL,
    `tanggal_update` date NOT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_vendor_barang`
--
INSERT INTO
  `tb_vendor_barang` (
    `id_vendor_barang`,
    `id_vendor`,
    `id_barang`,
    `harga_vendor`,
    `tanggal_update`
  )
VALUES
  -- Apple products (vendor 1)
  (1, 1, 1, 15000000, '2025-07-20'),
  (2, 1, 2, 13000000, '2025-07-20'),
  (3, 1, 3, 10500000, '2025-07-20'),
  (4, 1, 4, 8000000, '2025-07-20'),
  (5, 1, 5, 4500000, '2025-07-20'),
  (6, 1, 26, 12500000, '2025-07-20'),
  (7, 1, 27, 25000000, '2025-07-20'),
  (8, 1, 51, 1200000, '2025-07-20'),
  (9, 1, 52, 1050000, '2025-07-20'),
  (10, 1, 53, 850000, '2025-07-20'),
  (11, 1, 54, 800000, '2025-07-20'),
  (12, 1, 55, 450000, '2025-07-20'),
  (13, 1, 56, 650000, '2025-07-20'),
  (14, 1, 57, 500000, '2025-07-20'),
  (15, 1, 58, 450000, '2025-07-20'),
  (16, 1, 76, 80000, '2025-07-20'),
  (17, 1, 77, 70000, '2025-07-20'),
  (18, 1, 78, 65000, '2025-07-20'),
  (19, 1, 82, 120000, '2025-07-20'),
  (20, 1, 83, 100000, '2025-07-20'),
  (21, 1, 88, 150000, '2025-07-20'),
  (22, 1, 91, 80000, '2025-07-20'),
  -- Samsung products (vendor 2)
  (23, 2, 6, 13000000, '2025-07-21'),
  (24, 2, 7, 9200000, '2025-07-21'),
  (25, 2, 8, 3800000, '2025-07-21'),
  (26, 2, 9, 2800000, '2025-07-21'),
  (27, 2, 10, 1400000, '2025-07-21'),
  (28, 2, 59, 1500000, '2025-07-21'),
  (29, 2, 60, 1150000, '2025-07-21'),
  (30, 2, 61, 650000, '2025-07-21'),
  (31, 2, 62, 500000, '2025-07-21'),
  (32, 2, 63, 450000, '2025-07-21'),
  (33, 2, 64, 400000, '2025-07-21'),
  (34, 2, 65, 350000, '2025-07-21'),
  (35, 2, 79, 75000, '2025-07-21'),
  (36, 2, 80, 65000, '2025-07-21'),
  (37, 2, 84, 110000, '2025-07-21'),
  -- Xiaomi products (vendor 3)
  (38, 3, 11, 6200000, '2025-07-22'),
  (39, 3, 12, 5100000, '2025-07-22'),
  (40, 3, 13, 1800000, '2025-07-22'),
  (41, 3, 14, 3400000, '2025-07-22'),
  (42, 3, 15, 2600000, '2025-07-22'),
  (43, 3, 66, 800000, '2025-07-22'),
  (44, 3, 67, 300000, '2025-07-22'),
  (45, 3, 68, 400000, '2025-07-22'),
  (46, 3, 69, 250000, '2025-07-22'),
  (47, 3, 81, 40000, '2025-07-22'),
  (48, 3, 85, 60000, '2025-07-22'),
  -- OPPO products (vendor 4)
  (49, 4, 16, 6500000, '2025-07-23'),
  (50, 4, 17, 2000000, '2025-07-23'),
  (51, 4, 70, 950000, '2025-07-23'),
  (52, 4, 71, 420000, '2025-07-23'),
  -- Vivo products (vendor 5)
  (53, 5, 18, 5200000, '2025-07-24'),
  (54, 5, 19, 1600000, '2025-07-24'),
  (55, 5, 20, 1200000, '2025-07-24'),
  (56, 5, 72, 650000, '2025-07-24'),
  (57, 5, 73, 350000, '2025-07-24'),
  -- Realme products (vendor 6)
  (58, 6, 21, 7000000, '2025-07-25'),
  (59, 6, 22, 4200000, '2025-07-25'),
  (60, 6, 23, 1400000, '2025-07-25'),
  (61, 6, 24, 900000, '2025-07-25'),
  (62, 6, 25, 600000, '2025-07-25'),
  (63, 6, 74, 850000, '2025-07-25'),
  (64, 6, 75, 400000, '2025-07-25'),
  -- Lenovo products (vendor 7)
  (65, 7, 31, 6200000, '2025-07-26'),
  (66, 7, 32, 12800000, '2025-07-26'),
  (67, 7, 33, 7800000, '2025-07-26'),
  (68, 7, 34, 9500000, '2025-07-26'),
  (69, 7, 35, 8700000, '2025-07-26'),
  (70, 7, 39, 4400000, '2025-07-26'),
  (71, 7, 40, 3300000, '2025-07-26'),
  (72, 7, 42, 3000000, '2025-07-26'),
  (73, 7, 44, 2800000, '2025-07-26'),
  (74, 7, 46, 2200000, '2025-07-26'),
  (75, 7, 48, 3800000, '2025-07-26'),
  (76, 7, 50, 3300000, '2025-07-26'),
  -- ASUS products (vendor 8)
  (77, 8, 28, 7500000, '2025-07-27'),
  (78, 8, 29, 11200000, '2025-07-27'),
  (79, 8, 30, 15500000, '2025-07-27'),
  (80, 8, 36, 10200000, '2025-07-27'),
  (81, 8, 37, 5200000, '2025-07-27'),
  (82, 8, 38, 3600000, '2025-07-27'),
  (83, 8, 41, 4600000, '2025-07-27'),
  (84, 8, 43, 4100000, '2025-07-27'),
  (85, 8, 45, 2500000, '2025-07-27'),
  (86, 8, 47, 1900000, '2025-07-27'),
  (87, 8, 49, 2800000, '2025-07-27'),
  -- Sparepart from vendor 9
  (88, 9, 51, 1200000, '2025-07-28'),
  (89, 9, 52, 1050000, '2025-07-28'),
  (90, 9, 53, 850000, '2025-07-28'),
  (91, 9, 54, 800000, '2025-07-28'),
  (92, 9, 55, 450000, '2025-07-28'),
  (93, 9, 56, 650000, '2025-07-28'),
  (94, 9, 57, 500000, '2025-07-28'),
  (95, 9, 58, 450000, '2025-07-28'),
  (96, 9, 59, 1500000, '2025-07-28'),
  (97, 9, 60, 1150000, '2025-07-28'),
  (98, 9, 61, 650000, '2025-07-28'),
  (99, 9, 62, 500000, '2025-07-28'),
  (100, 9, 63, 450000, '2025-07-28'),
  (101, 9, 64, 400000, '2025-07-28'),
  (102, 9, 65, 350000, '2025-07-28'),
  (103, 9, 66, 800000, '2025-07-28'),
  (104, 9, 67, 300000, '2025-07-28'),
  (105, 9, 68, 400000, '2025-07-28'),
  (106, 9, 69, 250000, '2025-07-28'),
  (107, 9, 70, 950000, '2025-07-28'),
  (108, 9, 71, 420000, '2025-07-28'),
  (109, 9, 72, 650000, '2025-07-28'),
  (110, 9, 73, 350000, '2025-07-28'),
  (111, 9, 74, 850000, '2025-07-28'),
  (112, 9, 75, 400000, '2025-07-28'),
  -- Accessories from vendor 10
  (113, 10, 76, 80000, '2025-07-29'),
  (114, 10, 77, 70000, '2025-07-29'),
  (115, 10, 78, 65000, '2025-07-29'),
  (116, 10, 79, 75000, '2025-07-29'),
  (117, 10, 80, 65000, '2025-07-29'),
  (118, 10, 81, 40000, '2025-07-29'),
  (119, 10, 82, 120000, '2025-07-29'),
  (120, 10, 83, 100000, '2025-07-29'),
  (121, 10, 84, 110000, '2025-07-29'),
  (122, 10, 85, 60000, '2025-07-29'),
  (123, 10, 86, 120000, '2025-07-29'),
  (124, 10, 87, 180000, '2025-07-29'),
  (125, 10, 88, 150000, '2025-07-29'),
  (126, 10, 89, 200000, '2025-07-29'),
  (127, 10, 90, 50000, '2025-07-29'),
  (128, 10, 91, 80000, '2025-07-29'),
  (129, 10, 92, 150000, '2025-07-29'),
  (130, 10, 93, 220000, '2025-07-29'),
  (131, 10, 94, 180000, '2025-07-29'),
  (132, 10, 95, 60000, '2025-07-29'),
  (133, 10, 96, 150000, '2025-07-29'),
  (134, 10, 97, 80000, '2025-07-29'),
  (135, 10, 98, 120000, '2025-07-29'),
  (136, 10, 99, 40000, '2025-07-29'),
  (137, 10, 100, 30000, '2025-07-29');

-- --------------------------------------------------------
--
-- Struktur dari tabel `tb_redeem`
--
CREATE TABLE
  `tb_redeem` (
    `id_redeem` int (11) NOT NULL,
    `id_pelanggan` int (11) NOT NULL,
    `id_hadiah` int (11) NOT NULL,
    `poin_digunakan` int (11) NOT NULL,
    `tanggal_redeem` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status_redeem` enum ('pending', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
    `id_karyawan` int (11) DEFAULT NULL,
    `catatan` text DEFAULT NULL
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Dumping data untuk tabel `tb_redeem`
--
INSERT INTO
  `tb_redeem` (
    `id_redeem`,
    `id_pelanggan`,
    `id_hadiah`,
    `poin_digunakan`,
    `tanggal_redeem`,
    `status_redeem`,
    `id_karyawan`,
    `catatan`
  )
VALUES
  (
    1,
    1,
    1,
    100,
    '2025-07-28 10:30:00',
    'selesai',
    2,
    'Powerbank berhasil ditukar'
  ),
  (
    2,
    2,
    3,
    50,
    '2025-07-29 14:15:00',
    'selesai',
    1,
    'Voucher diskon 10% sudah digunakan'
  ),
  (
    3,
    4,
    4,
    75,
    '2025-07-27 16:45:00',
    'selesai',
    3,
    'Case premium untuk iPhone 13'
  );

--
-- Indexes for dumped tables
--
--
-- Indeks untuk tabel `tb_barang`
--
ALTER TABLE `tb_barang` ADD PRIMARY KEY (`id_barang`),
ADD UNIQUE KEY `kode_barang` (`kode_barang`),
ADD KEY `id_jenis` (`id_jenis`);

--
-- Indeks untuk tabel `tb_barang_masuk`
--
ALTER TABLE `tb_barang_masuk` ADD PRIMARY KEY (`id_barang_masuk`),
ADD UNIQUE KEY `bm_kode` (`bm_kode`),
ADD KEY `id_vendor` (`id_vendor`);

--
-- Indeks untuk tabel `tb_bm_detail`
--
ALTER TABLE `tb_bm_detail` ADD PRIMARY KEY (`id_bm_detail`),
ADD KEY `id_barang` (`id_barang`),
ADD KEY `id_barang_masuk` (`id_barang_masuk`);

--
-- Indeks untuk tabel `tb_jenis_barang`
--
ALTER TABLE `tb_jenis_barang` ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan` ADD PRIMARY KEY (`id_karyawan`),
ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `tb_pelanggan`
--
ALTER TABLE `tb_pelanggan` ADD PRIMARY KEY (`id_pelanggan`),
ADD UNIQUE KEY `no_telp` (`no_telp`);

--
-- Indeks untuk tabel `tb_pengeluaran`
--
ALTER TABLE `tb_pengeluaran` ADD PRIMARY KEY (`id_pengeluaran`),
ADD KEY `id_karyawan` (`id_karyawan`);

--
-- Indeks untuk tabel `tb_penjualan`
--
ALTER TABLE `tb_penjualan` ADD PRIMARY KEY (`id_penjualan`),
ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
ADD KEY `id_barang` (`id_barang`),
ADD KEY `id_karyawan` (`id_karyawan`),
ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- Indeks untuk tabel `tb_perbaikan`
--
ALTER TABLE `tb_perbaikan` ADD PRIMARY KEY (`id_perbaikan`),
ADD KEY `id_karyawan` (`id_karyawan`),
ADD KEY `id_pelanggan` (`id_pelanggan`),
ADD KEY `idx_tanggal` (`tanggal`),
ADD KEY `idx_status` (`status_perbaikan`);

--
-- Indeks untuk tabel `tb_return`
--
ALTER TABLE `tb_return` ADD PRIMARY KEY (`id_return`),
ADD KEY `id_barang` (`id_barang`),
ADD KEY `id_vendor` (`id_vendor`);

--
-- Indeks untuk tabel `tb_vendor`
--
ALTER TABLE `tb_vendor` ADD PRIMARY KEY (`id_vendor`),
ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `tb_hadiah`
--
ALTER TABLE `tb_hadiah` ADD PRIMARY KEY (`id_hadiah`);

--
-- Indeks untuk tabel `tb_vendor_barang`
--
ALTER TABLE `tb_vendor_barang` ADD PRIMARY KEY (`id_vendor_barang`),
ADD KEY `id_vendor` (`id_vendor`),
ADD KEY `id_barang` (`id_barang`),
ADD UNIQUE KEY `vendor_barang_unique` (`id_vendor`, `id_barang`);

--
-- Indeks untuk tabel `tb_redeem`
--
ALTER TABLE `tb_redeem` ADD PRIMARY KEY (`id_redeem`),
ADD KEY `id_pelanggan` (`id_pelanggan`),
ADD KEY `id_hadiah` (`id_hadiah`),
ADD KEY `id_karyawan` (`id_karyawan`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--
--
-- AUTO_INCREMENT untuk tabel `tb_barang`
--
ALTER TABLE `tb_barang` MODIFY `id_barang` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 101;

--
-- AUTO_INCREMENT untuk tabel `tb_barang_masuk`
--
ALTER TABLE `tb_barang_masuk` MODIFY `id_barang_masuk` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 11;

--
-- AUTO_INCREMENT untuk tabel `tb_bm_detail`
--
ALTER TABLE `tb_bm_detail` MODIFY `id_bm_detail` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 138;

--
-- AUTO_INCREMENT untuk tabel `tb_jenis_barang`
--
ALTER TABLE `tb_jenis_barang` MODIFY `id` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 5;

--
-- AUTO_INCREMENT untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan` MODIFY `id_karyawan` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 6;

--
-- AUTO_INCREMENT untuk tabel `tb_pelanggan`
--
ALTER TABLE `tb_pelanggan` MODIFY `id_pelanggan` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 5;

--
-- AUTO_INCREMENT untuk tabel `tb_pengeluaran`
--
ALTER TABLE `tb_pengeluaran` MODIFY `id_pengeluaran` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 13;

--
-- AUTO_INCREMENT untuk tabel `tb_penjualan`
--
ALTER TABLE `tb_penjualan` MODIFY `id_penjualan` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 13;

--
-- AUTO_INCREMENT untuk tabel `tb_perbaikan`
--
ALTER TABLE `tb_perbaikan` MODIFY `id_perbaikan` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 8;

--
-- AUTO_INCREMENT untuk tabel `tb_return`
--
ALTER TABLE `tb_return` MODIFY `id_return` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 7;

--
-- AUTO_INCREMENT untuk tabel `tb_vendor`
--
ALTER TABLE `tb_vendor` MODIFY `id_vendor` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 11;

--
-- AUTO_INCREMENT untuk tabel `tb_hadiah`
--
ALTER TABLE `tb_hadiah` MODIFY `id_hadiah` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 7;

--
-- AUTO_INCREMENT untuk tabel `tb_vendor_barang`
--
ALTER TABLE `tb_vendor_barang` MODIFY `id_vendor_barang` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 138;

--
-- AUTO_INCREMENT untuk tabel `tb_redeem`
--
ALTER TABLE `tb_redeem` MODIFY `id_redeem` int (11) NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--
--
-- Ketidakleluasaan untuk tabel `tb_barang`
--
ALTER TABLE `tb_barang` ADD CONSTRAINT `tb_barang_ibfk_1` FOREIGN KEY (`id_jenis`) REFERENCES `tb_jenis_barang` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_barang_masuk`
--
ALTER TABLE `tb_barang_masuk` ADD CONSTRAINT `tb_barang_masuk_ibfk_1` FOREIGN KEY (`id_vendor`) REFERENCES `tb_vendor` (`id_vendor`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_bm_detail`
--
ALTER TABLE `tb_bm_detail` ADD CONSTRAINT `tb_bm_detail_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `tb_barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_bm_detail_ibfk_2` FOREIGN KEY (`id_barang_masuk`) REFERENCES `tb_barang_masuk` (`id_barang_masuk`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_pengeluaran`
--
ALTER TABLE `tb_pengeluaran` ADD CONSTRAINT `tb_pengeluaran_ibfk_1` FOREIGN KEY (`id_karyawan`) REFERENCES `tb_karyawan` (`id_karyawan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_penjualan`
--
ALTER TABLE `tb_penjualan` ADD CONSTRAINT `tb_penjualan_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `tb_pelanggan` (`id_pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_penjualan_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `tb_barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_penjualan_ibfk_3` FOREIGN KEY (`id_karyawan`) REFERENCES `tb_karyawan` (`id_karyawan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_perbaikan`
--
ALTER TABLE `tb_perbaikan` ADD CONSTRAINT `tb_perbaikan_ibfk_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `tb_karyawan` (`id_karyawan`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_perbaikan_ibfk_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `tb_pelanggan` (`id_pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_return`
--
ALTER TABLE `tb_return` ADD CONSTRAINT `tb_return_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `tb_barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_return_ibfk_2` FOREIGN KEY (`id_vendor`) REFERENCES `tb_vendor` (`id_vendor`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_vendor_barang`
--
ALTER TABLE `tb_vendor_barang` ADD CONSTRAINT `tb_vendor_barang_ibfk_1` FOREIGN KEY (`id_vendor`) REFERENCES `tb_vendor` (`id_vendor`) ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT `tb_vendor_barang_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `tb_barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_redeem`
--
ALTER TABLE `tb_redeem` ADD CONSTRAINT `tb_redeem_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `tb_pelanggan` (`id_pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_redeem_ibfk_2` FOREIGN KEY (`id_hadiah`) REFERENCES `tb_hadiah` (`id_hadiah`) ON DELETE RESTRICT ON UPDATE CASCADE,
ADD CONSTRAINT `tb_redeem_ibfk_3` FOREIGN KEY (`id_karyawan`) REFERENCES `tb_karyawan` (`id_karyawan`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- --------------------------------------------------------
--
-- Update untuk tracking sparepart perbaikan
-- Ditambahkan untuk sistem otomatis pengurangan stok sparepart
--
--
-- Menambah kolom tracking di tabel perbaikan
--
ALTER TABLE `tb_perbaikan`
ADD COLUMN `stok_dikurangi` ENUM ('ya', 'tidak') DEFAULT 'tidak' COMMENT 'Status apakah stok sudah dikurangi atau belum';

--
-- Struktur dari tabel `tb_sparepart_perbaikan`
-- Tabel untuk tracking penggunaan sparepart dalam perbaikan
--
CREATE TABLE
  IF NOT EXISTS `tb_sparepart_perbaikan` (
    `id_tracking` int (11) NOT NULL AUTO_INCREMENT,
    `id_perbaikan` int (11) NOT NULL,
    `id_barang` int (11) NOT NULL,
    `nama_sparepart` varchar(255) NOT NULL,
    `jumlah_digunakan` int (11) DEFAULT 1,
    `tanggal_digunakan` datetime DEFAULT CURRENT_TIMESTAMP,
    `created_by` varchar(100) DEFAULT NULL,
    PRIMARY KEY (`id_tracking`),
    KEY `idx_perbaikan` (`id_perbaikan`),
    KEY `idx_barang` (`id_barang`),
    KEY `idx_nama_sparepart` (`nama_sparepart`)
  ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

--
-- Ketidakleluasaan untuk tabel `tb_sparepart_perbaikan`
--
ALTER TABLE `tb_sparepart_perbaikan` ADD CONSTRAINT `tb_sparepart_perbaikan_ibfk_1` FOREIGN KEY (`id_perbaikan`) REFERENCES `tb_perbaikan` (`id_perbaikan`) ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT `tb_sparepart_perbaikan_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `tb_barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Index untuk performa query
--
ALTER TABLE `tb_perbaikan` ADD INDEX `idx_status_sparepart` (`status_perbaikan`, `nama_sparepart`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;

/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;

/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;