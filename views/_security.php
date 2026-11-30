<?php
/**
 * Security Protection for View Files
 * Mencegah akses langsung ke file-file view
 * File view hanya boleh diakses melalui sistem routing di index.php
 */

// Cegah akses langsung ke file view
if (!defined('MAIN_ACCESS') && basename($_SERVER['PHP_SELF']) !== 'index.php') {
    header('Location: ' . (dirname($_SERVER['PHP_SELF']) === '/views' ? '../' : '') . 'index.php');
    exit();
}

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan user sudah login
if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header('Location: ' . (dirname($_SERVER['PHP_SELF']) === '/views' ? '../' : '') . 'login.php');
    exit();
}
?>
