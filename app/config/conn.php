<?php
$hostname = getenv('DB_HOST') ?: 'localhost';
$port = (int) (getenv('DB_PORT') ?: 3306);
$username = getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$database = getenv('DB_DATABASE') ?: 'db_fazarphone';

$con = mysqli_connect($hostname, $username, $password, $database, $port);
if (!$con) {
    error_log("Connection failed: " . mysqli_connect_error());
    http_response_code(503);
    die("Koneksi database gagal. Silakan coba lagi nanti.");
}
mysqli_set_charset($con, "utf8mb4");
mysqli_query($con, "SET SESSION sql_mode = TRIM(BOTH ',' FROM REPLACE(REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''), ',,', ','))");
