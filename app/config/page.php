<?php
if (isset($_GET['backup_app'])) {
    include('proses/backup_app.php');
} else if (isset($_GET['backup_db'])) {
    include('proses/backup_db.php');
} else if (isset($_GET['kasir'])) {
    $master = $kasir = true;
    $views = 'views/master/kasir.php';
} else if (isset($_GET['vendor'])) {
    $master = $vendor = true;
    $views = 'views/master/vendor.php';
} else if (isset($_GET['stok_barang'])) {
    $barang = $stok_barang = true;
    $views = 'views/master/stok_barang.php';
} else if (isset($_GET['barang_masuk'])) {
    $barang = $barang_masuk = true;
    $views = 'views/master/barang_masuk.php';
} else if (isset($_GET['jenis_barang'])) {
    $master = $jenis_barang = true;
    $views = 'views/master/jenis_barang.php';
} else if (isset($_GET['pelanggan'])) {
    $master = $pelanggan = true;
    $views = 'views/master/pelanggan.php';
} else if (isset($_GET['hadiah'])) {
    $master = $hadiah = true;
    $views = 'views/master/hadiah.php';
} else if (isset($_GET['gudang'])) {
    $master = $gudang = true;
    $views = 'views/master/gudang.php';
} else if (isset($_GET['transfer_gudang'])) {
    $barang = $transfer_gudang = true;
    $views = 'views/stok/transfer_gudang.php';
} else if (isset($_GET['servis_detail'])) {
    $transaksi = $perbaikan = true;
    $views = 'views/transaksi/servis_detail.php';
} else if (isset($_GET['piutang_hutang'])) {
    $transaksi = $piutang_hutang = true;
    $views = 'views/transaksi/piutang_hutang.php';
} else if (isset($_GET['garansi'])) {
    $transaksi = $garansi = true;
    $views = 'views/garansi/garansi.php';
} else if (isset($_GET['retur_penjualan'])) {
    $transaksi = $retur_penjualan = true;
    $views = 'views/transaksi/retur_penjualan.php';
} else if (isset($_GET['tagihan_garansi'])) {
    $tagihan_garansi = true;
    $views = 'views/pelanggan/tagihan_garansi.php';
} else if (isset($_GET['penjualan'])) {
    $transaksi = $penjualan = true;
    $views = 'views/transaksi/penjualan.php';
}
  else if (isset($_GET['return'])) {
    $transaksi = $return = true;
    $views = 'views/transaksi/return.php';  
}  
 else if (isset($_GET['pengeluaran'])) {
    $transaksi = $pengeluaran = true;
    $views = 'views/transaksi/pengeluaran.php';
} else if (isset($_GET['perbaikan'])) {
    $transaksi = $perbaikan = true;
    $views = 'views/transaksi/perbaikan.php';
} else if (isset($_GET['redeem'])) {
    $transaksi = $redeem = true;
    $views = 'views/transaksi/redeem.php';
} else if (isset($_GET['lap_barangmasuk'])) {
    $laporan = $lap_barangmasuk = true;
    $views = 'views/laporan/lap_barangmasuk.php';
} else if (isset($_GET['lap_penjualan'])) {
    $laporan = $lap_penjualan = true;
    $views = 'views/laporan/lap_penjualan.php';
} else if (isset($_GET['lap_perbaikan'])) {
    $laporan = $lap_perbaikan = true;
    $views = 'views/laporan/lap_perbaikan.php';
} else if (isset($_GET['lap_pengeluaran'])) {
    $laporan = $lap_pengeluaran = true;
    $views = 'views/laporan/lap_pengeluaran.php';
} else if (isset($_GET['lap_keuntungan'])) {
    $laporan = $lap_keuntungan = true;
    $views = 'views/laporan/lap_keuntungan.php';
} else if (isset($_GET['lap_stok'])) {
    $laporan = $lap_stok = true;
    $views = 'views/laporan/lap_stok.php';
} else if (isset($_GET['lap_return'])) {
    $laporan = $lap_return = true;
    $views = 'views/laporan/lap_return.php';
} else if (isset($_GET['lap_redeem'])) {
    $laporan = $lap_redeem = true;
    $views = 'views/laporan/lap_redeem.php';
} else if (isset($_GET['jurnal_umum'])) {
    $keuangan = $jurnal_umum = true;
    $views = 'views/keuangan/jurnal_umum.php';
} else if (isset($_GET['kas_arus_kas'])) {
    $keuangan = $kas_arus_kas = true;
    $views = 'views/keuangan/kas_arus_kas.php';
} else if (isset($_GET['pengaturan_keuangan'])) {
    $keuangan = $pengaturan_keuangan = true;
    $views = 'views/keuangan/pengaturan_keuangan.php';
} else if (isset($_GET['riwayat_pembelian'])) {
    // Halaman khusus pelanggan
    $riwayat_pembelian = true;
    $views = 'views/pelanggan/riwayat_pembelian.php';
} else if (isset($_GET['riwayat_perbaikan'])) {
    // Halaman khusus pelanggan
    $riwayat_perbaikan = true;
    $views = 'views/pelanggan/riwayat_perbaikan.php';
} else if (isset($_GET['riwayat_redeem'])) {
    // Halaman khusus pelanggan
    $riwayat_redeem = true;
    $views = 'views/pelanggan/riwayat_redeem.php';
} else if (isset($_GET['tukar_hadiah'])) {
    // Halaman khusus pelanggan
    $tukar_hadiah = true;
    $views = 'views/pelanggan/tukar_hadiah.php';
} else if (isset($_GET['profil'])) {
    // Halaman khusus pelanggan
    $profil = true;
    $views = 'views/pelanggan/profil.php';
} else {
    $home  = true;
    // Pilih home page berdasarkan role
    if (isset($_SESSION['role']) && $_SESSION['role'] == 'pelanggan') {
        $views = 'views/home_pelanggan.php';
    } else {
        $views = 'views/home.php';
    }
}
?>