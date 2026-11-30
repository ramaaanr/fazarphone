<?php
$hostname = "localhost";
$username = "root";
$password = "";
$database = "db_fazarphone";

$con = mysqli_connect($hostname, $username, $password, $database);
if (!$con) {
    error_log("Connection failed: " . mysqli_connect_error());
    die("Koneksi database gagal. Silakan coba lagi nanti.");
}
mysqli_set_charset($con, "utf8mb4");