<?php 
ob_start(); // Start output buffering
session_start();

// Define konstanta untuk mencegah akses langsung ke views
define('MAIN_ACCESS', true);

if(!isset($_SESSION['id']) || !isset($_SESSION['role'])):
    ob_end_clean(); // Clean output buffer before redirect
    header("Location: login.php");
    exit();
else:
    include('config/header.php');
    session_timeout();
?>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <?php include "config/page.php"; ?>
        <?php 
        // Pilih sidebar berdasarkan role
        if (isset($_SESSION['role']) && $_SESSION['role'] == 'pelanggan') {
            include "config/sidebar_pelanggan.php";
        } else {
            include "config/sidebar.php";
        }
        ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">
                <?php include "config/topbar.php"; ?>

                <?php if(isset($_SESSION['success'])):?>
                <div class="flash-data-berhasil" data-berhasil="<?= $_SESSION['success']; ?>"></div>
                <?php endif; unset($_SESSION['success']);?>
                <?php if(isset($_SESSION['error'])):?>
                <div class="flash-data-gagal" data-gagal="<?= $_SESSION['error']; ?>"></div>
                <?php endif; unset($_SESSION['error']);?>
                <?php include ($views); ?>
            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Fazar Phone <?= date('Y'); ?> 
                        </span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->
    <?php include "config/footer.php"; ?>
    <?php endif;?>