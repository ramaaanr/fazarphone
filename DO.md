
## Rencana Implementasi (2 file + 1 file kecil)

**1. Tabel `stok_barang.php` — kolom STOK menampilkan rincian per gudang**

Ganti subquery stok menjadi join `tb_stok_gudang` + `tb_gudang` dan pakai `GROUP_CONCAT`:

```sql
LEFT JOIN (
    SELECT sg.id_barang,
           SUM(sg.stok) AS stok,
           GROUP_CONCAT(CONCAT(g.nama, ': ', sg.stok) ORDER BY g.id_gudang SEPARATOR ' | ') AS stok_per_gudang
    FROM tb_stok_gudang sg
    JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
    GROUP BY sg.id_barang
) sg ON sg.id_barang = b.id_barang
```

Render: angka total tetap besar (13+2 = stok tersisa), di bawahnya badge kecil per gudang, contoh:
```
15 unit
[ Toko: 13 ] [ Gudang B: 2 ]
```
(badge merah jika 0, kuning jika ≤ minimum). Bonus opsional: dropdown filter "Semua gudang / per gudang" di header tabel.

**2. Modal detail — `view_barang_detail.php` kembalikan array per gudang**

Tambah query:
```sql
SELECT g.nama AS nama_gudang, sg.stok
FROM tb_stok_gudang sg
JOIN tb_gudang g ON g.id_gudang = sg.id_gudang
WHERE sg.id_barang = ? AND g.aktif = 1
```
Kirim sebagai `data['gudang_stok'] = [...]`, lalu di modal `stok_barang.php` render tabel kecil: **Gudang | Stok | Bar chart mini** — jadi saat BB-M3-04 Anda transfer 2 unit, buka detail dan langsung terlihat "15 unit total: 13 di A, 2 di B".

**3. Bonus konsistensi (opsional, bisa menyusul)**: alert "Stok Menipis" di `stok_barang.php` masih pakai rumus lama `b.stok_barang - SUM(p.stok_dijual)` — sebaiknya disamakan ke `SUM(sg.stok)` per gudang (pakai `stok_di_bawah_minimum()` yang sudah tersedia di `config/stok.php`) supaya tidak dobel logika.

## Estimasi

- **Wajib (poin 1–2):** 2 file, ±150 baris perubahan, tanpa migrasi database, tanpa sentuh logika stok → aman untuk testing BB-M3-04.
- **Poin 3:** 1 blok query, terpisah.

Catatan: push lewat plugin GitHub masih terblokir izin (403 kemarin). Kalau Anda mau, saya eksekusi sekarang dan siapkan file jadinya untuk Anda commit manual, atau Anda perbaiki dulu akses App-nya (Settings → Applications → beri akses repo `fazarphone`) lalu saya push langsung. Eksekusi?