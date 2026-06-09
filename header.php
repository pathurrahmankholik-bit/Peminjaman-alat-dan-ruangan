<?php
// header.php
require_once 'config.php';

// Cek apakah user sudah login. Jika belum, lempar ke login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'Mahasiswa';
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Peminjaman Kampus</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="style.css" rel="stylesheet">
</head>
<body>

    <!-- Glowing background elements -->
    <div class="glowing-orb orb-1"></div>
    <div class="glowing-orb orb-2"></div>

    <div class="main-wrapper">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="text-decoration-none d-flex align-items-center text-white">
                    <i class="bi bi-bank2 fs-3 text-purple me-2"></i>
                    <span class="fs-5 fw-bold tracking-wide">SIPERBA</span>
                </a>
            </div>

            <!-- Profile Info -->
            <div class="px-4 py-3 border-bottom border-secondary border-opacity-10 d-flex align-items-center">
                <div class="bg-purple text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px; background: linear-gradient(135deg, var(--accent-purple), var(--accent-teal));">
                    <span class="fw-bold"><?= strtoupper(substr($username, 0, 2)) ?></span>
                </div>
                <div>
                    <h6 class="mb-0 fw-semibold text-white"><?= htmlspecialchars($username) ?></h6>
                    <span class="badge bg-opacity-10 bg-info text-info small" style="font-size: 0.75rem;"><?= $user_role ?></span>
                </div>
            </div>

            <ul class="sidebar-menu">
                <li class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <a href="dashboard.php">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- Menu Khusus Mahasiswa -->
                <?php if ($user_role == 'Mahasiswa') : ?>
                    <li class="<?= $current_page == 'form_pinjam.php' ? 'active' : '' ?>">
                        <a href="form_pinjam.php">
                            <i class="bi bi-journal-plus"></i>
                            <span>Buat Booking</span>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- Menu Khusus Admin -->
                <?php if ($user_role == 'Admin') : ?>
                    <li class="<?= $current_page == 'kelola_barang.php' ? 'active' : '' ?>">
                        <a href="kelola_barang.php">
                            <i class="bi bi-box-seam"></i>
                            <span>Kelola Barang</span>
                        </a>
                    </li>
                    <li class="<?= $current_page == 'kelola_ruangan.php' ? 'active' : '' ?>">
                        <a href="kelola_ruangan.php">
                            <i class="bi bi-door-open"></i>
                            <span>Kelola Ruangan</span>
                        </a>
                    </li>
                <?php endif; ?>

                <li class="mt-4 pt-4 border-top border-secondary border-opacity-10">
                    <a href="logout.php" class="text-danger-hover">
                        <i class="bi bi-box-arrow-right text-danger"></i>
                        <span class="text-danger">Logout</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content Area -->
        <div id="content">
            <!-- Top Navbar for Mobile Toggle & Info -->
            <nav class="navbar navbar-expand-lg navbar-dark bg-transparent mb-4 px-0">
                <div class="container-fluid px-0">
                    <button type="button" id="sidebarCollapse" class="btn btn-secondary border-0 d-lg-none me-3">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <div class="d-flex ms-auto align-items-center text-white">
                        <span class="small text-muted me-3 d-none d-md-inline"><i class="bi bi-calendar3 me-2"></i><?= tanggalIndo(date('Y-m-d')) ?></span>
                        <div class="vr bg-secondary mx-3 d-none d-md-inline" style="height: 20px;"></div>
                        <a href="index.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
                            <i class="bi bi-house-door me-1"></i> Beranda Utama
                        </a>
                    </div>
                </div>
            </nav>
