<!-- Sidebar untuk Pelanggan -->
<ul class="navbar-nav bg-gradient-info sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
        <div class="sidebar-brand-text mx-3"> FAZAR PHONE</div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <!-- Nav Item - Dashboard -->
    <li class="nav-item <?= isset($home) ? 'active' : ''; ?>">
        <a class="nav-link" href="?#">
            <i class="fas fa-fw fa-home"></i>
            <span>Dashboard</span></a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Heading -->
    <div class="sidebar-heading">
        Menu Pelanggan
    </div>

    <!-- Nav Item - Riwayat Pembelian -->
    <li class="nav-item <?= isset($riwayat_pembelian) ? 'active' : ''; ?>">
        <a class="nav-link" href="?riwayat_pembelian">
            <i class="fas fa-fw fa-shopping-cart"></i>
            <span>Riwayat Pembelian</span></a>
    </li>

    <!-- Nav Item - Tagihan & Garansi Saya -->
    <li class="nav-item <?= isset($tagihan_garansi) ? 'active' : ''; ?>">
        <a class="nav-link" href="?tagihan_garansi">
            <i class="fas fa-fw fa-file-invoice-dollar"></i>
            <span>Tagihan &amp; Garansi Saya</span></a>
    </li>

    <!-- Nav Item - Riwayat Perbaikan -->
    <li class="nav-item <?= isset($riwayat_perbaikan) ? 'active' : ''; ?>">
        <a class="nav-link" href="?riwayat_perbaikan">
            <i class="fas fa-fw fa-tools"></i>
            <span>Riwayat Perbaikan</span></a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Heading -->
    <div class="sidebar-heading">
        Redeem Point
    </div>

    <!-- Nav Item - Tukar Hadiah -->
    <li class="nav-item <?= isset($tukar_hadiah) ? 'active' : ''; ?>">
        <a class="nav-link" href="?tukar_hadiah">
            <i class="fas fa-fw fa-gift"></i>
            <span>Tukar Hadiah</span></a>
    </li>

    <!-- Nav Item - Riwayat Redeem -->
    <li class="nav-item <?= isset($riwayat_redeem) ? 'active' : ''; ?>">
        <a class="nav-link" href="?riwayat_redeem">
            <i class="fas fa-fw fa-history"></i>
            <span>Riwayat Redeem</span></a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Nav Item - Profil -->
    <li class="nav-item <?= isset($profil) ? 'active' : ''; ?>">
        <a class="nav-link" href="?profil">
            <i class="fas fa-fw fa-user"></i>
            <span>Profil Saya</span></a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

</ul>
<!-- End of Sidebar -->
