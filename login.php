<?php
// login.php
require_once 'config.php';

// Jika sudah login, langsung lempar ke dashboard.php
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Area - SIPERBA</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="style.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .login-card {
            max-width: 450px;
            width: 100%;
            padding: 3rem 2.5rem;
        }
    </style>
</head>
<body>

    <!-- Background Orbs -->
    <div class="glowing-orb orb-1"></div>
    <div class="glowing-orb orb-2"></div>

    <div class="container d-flex justify-content-center">
        <div class="login-card glass-panel text-center">
            
            <a href="index.php" class="text-decoration-none d-inline-flex align-items-center text-white mb-4">
                <i class="bi bi-bank2 text-purple me-2 fs-3"></i>
                <span class="fs-4 fw-bold">SIPERBA</span>
            </a>
            
            <h4 class="fw-bold mb-1 text-white">Selamat Datang Kembali</h4>
            <p class="text-secondary small mb-4">Masuk untuk mengelola dan membooking aset kampus</p>

            <?php if ($error == 'invalid'): ?>
                <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 text-start d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>Username atau Password salah!</div>
                </div>
            <?php endif; ?>

            <form action="proses_login.php" method="POST" class="text-start">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary border-opacity-25 text-secondary"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary border-opacity-25 text-secondary"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2.5 mb-3 fs-6">
                    Masuk Sekarang <i class="bi bi-box-arrow-in-right ms-1"></i>
                </button>
            </form>

            <hr class="border-secondary border-opacity-10 my-4">

            <div class="text-start bg-dark bg-opacity-20 p-3 rounded-3 border border-secondary border-opacity-10">
                <h6 class="text-muted fw-bold small text-uppercase mb-2"><i class="bi bi-info-circle me-1"></i> Akun Demo Default:</h6>
                <div class="d-flex flex-column gap-1 small text-secondary">
                    <div>🔑 Admin: <code>admin</code> / <code>admin</code></div>
                    <div>🔑 Pimpinan: <code>pimpinan</code> / <code>pimpinan</code></div>
                    <div>🔑 Mahasiswa: <code>mahasiswa</code> / <code>mahasiswa</code></div>
                </div>
            </div>

            <a href="index.php" class="btn btn-link btn-sm text-secondary text-decoration-none mt-3">
                <i class="bi bi-chevron-left"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

</body>
</html>
