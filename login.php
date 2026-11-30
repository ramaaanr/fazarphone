<?php
ob_start();
session_start();
include('config/conn.php');

$base_url = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") ? "https" : "http");
$base_url .= "://" . $_SERVER['HTTP_HOST'];
$base_url .= str_replace(basename($_SERVER['SCRIPT_NAME']), "", $_SERVER['SCRIPT_NAME']);

$error = '';

if (isset($_POST['cek_login'])) {
    $login_type = $_POST['login_type'];

    if ($login_type === 'karyawan') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password_karyawan'] ?? '');

        if (empty($username) || empty($password)) {
            $error = 'Harap isi username dan password';
        } else {
            $stmt = $con->prepare("SELECT * FROM tb_karyawan WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                if ($password === $data['password']) {
                    $_SESSION['id'] = $data['id_karyawan'];
                    $_SESSION['username'] = $data['username'];
                    $_SESSION['name'] = $data['nama'];
                    $_SESSION['role'] = $data['role'];
                    $_SESSION['LAST_ACTIVITY'] = time();
                    ob_end_clean();
                    header("Location: index.php");
                    exit();
                } else {
                    $error = 'Username atau password salah!';
                }
            } else {
                $error = 'Username atau password salah!';
            }
            $stmt->close();
        }
    } else {
        $no_telp = trim($_POST['no_telp'] ?? '');
        $password = trim($_POST['password_pelanggan'] ?? '');

        if (empty($no_telp) || empty($password)) {
            $error = 'Harap isi nomor telepon dan password';
        } else {
            $stmt = $con->prepare("SELECT * FROM tb_pelanggan WHERE no_telp = ?");
            $stmt->bind_param("s", $no_telp);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                if ($password === $data['password']) {
                    $_SESSION['id'] = $data['id_pelanggan'];
                    $_SESSION['no_telp'] = $data['no_telp'];
                    $_SESSION['name'] = $data['nama'];
                    $_SESSION['role'] = $data['role'];
                    $_SESSION['LAST_ACTIVITY'] = time();
                    ob_end_clean();
                    header("Location: index.php");
                    exit();
                } else {
                    $error = 'Nomor telepon atau password salah!';
                }
            } else {
                $error = 'Nomor telepon atau password salah!';
            }
            $stmt->close();
        }
    }

    if (!empty($error)) {
        $_SESSION['error'] = $error;
        ob_end_clean();
        header("Location: login.php");
        exit();
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Fazar Phone - Login</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= $base_url; ?>assets/img/logo.png">

    <link href="<?= $base_url; ?>assets/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="<?= $base_url; ?>assets/css/sb-admin-2.min.css" rel="stylesheet">

    <style>
        .switch {
            position: relative;
            display: inline-block;
            width: 160px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #17a2b8;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #28a745;
        }

        input:checked+.slider:before {
            transform: translateX(126px);
        }

        .slider-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-weight: bold;
            pointer-events: none;
            z-index: 1;
        }
    </style>
</head>

<body class="bg-gradient-info">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-lg my-5">
                    <div class="card-body">
                        <div class="text-center">
                            <img src="<?= $base_url; ?>assets/img/logo.png" style="width: 64px;" alt="Logo">
                            <h4 class="text-gray-900 mb-4">Selamat Datang di Fazar Phone</h4>
                            <div class="d-flex justify-content-center mb-4">
                                <label class="switch">
                                    <input type="checkbox" id="loginToggle">
                                    <span class="slider"></span>
                                    <span class="slider-text">PELANGGAN</span>
                                </label>
                            </div>
                        </div>

                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?= $_SESSION['success'];
                                                                unset($_SESSION['success']); ?></div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?= $_SESSION['error'];
                                                            unset($_SESSION['error']); ?></div>
                        <?php endif; ?>

                        <form method="post" id="loginForm">
                            <input type="hidden" name="login_type" id="login_type" value="pelanggan">

                            <div id="karyawanForm" style="display: none;">
                                <input name="username" class="form-control mb-3" type="text" placeholder="Username" autocomplete="off">
                                <input name="password_karyawan" class="form-control mb-3" type="password" placeholder="Password" autocomplete="off">
                            </div>

                            <div id="pelangganForm">
                                <input name="no_telp" class="form-control mb-3" type="text" placeholder="Nomor Telepon" autocomplete="off">
                                <input name="password_pelanggan" class="form-control mb-3" type="password" placeholder="Password" autocomplete="off">
                            </div>

                            <button type="submit" name="cek_login" class="btn btn-info btn-block" id="loginButton">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer class="text-center text-white mt-4">
        Created by <b>Muhammad Miftah Hidayat</b>
    </footer>

    <script src="<?= $base_url; ?>assets/vendor/jquery/jquery.min.js"></script>
    <script>
        $(function() {
            $('#loginToggle').change(function() {
                if (this.checked) {
                    $('#login_type').val('karyawan');
                    $('#karyawanForm').show();
                    $('#pelangganForm').hide();
                    $('body').removeClass('bg-gradient-info').addClass('bg-gradient-success');
                    $('#loginButton').removeClass('btn-info').addClass('btn-success');
                    $('.slider-text').text('KARYAWAN').css({
                        'padding-right': '30px'
                    });
                } else {
                    $('#login_type').val('pelanggan');
                    $('#karyawanForm').hide();
                    $('#pelangganForm').show();
                    $('body').removeClass('bg-gradient-success').addClass('bg-gradient-info');
                    $('#loginButton').removeClass('btn-success').addClass('btn-info');
                    $('.slider-text').text('PELANGGAN').css({
                        'padding-left': '30px'
                    });
                }
            }).trigger('change');
        });
    </script>
</body>

</html>