<?php
// index.php
require_once 'config.php';

// Ambil beberapa statistik publik untuk ditampilkan di landing page
try {
    $total_barang = $pdo->query("SELECT SUM(stok) FROM barang")->fetchColumn() ?? 0;
    $total_ruangan = $pdo->query("SELECT COUNT(*) FROM ruangan")->fetchColumn() ?? 0;
    $total_peminjaman = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Disetujui' OR status = 'Selesai'")->fetchColumn() ?? 0;
} catch (Exception $e) {
    $total_barang = 0;
    $total_ruangan = 0;
    $total_peminjaman = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPERBA - Sistem Peminjaman Aset Kampus</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="style.css" rel="stylesheet">
    <style>
        .hero-section {
            padding: 8rem 0 6rem 0;
            position: relative;
            overflow: hidden;
        }
        .navbar {
            background: rgba(15, 23, 42, 0.4) !important;
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .feature-box {
            transition: all 0.3s;
        }
        .feature-box:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>

    <!-- Background Orbs -->
    <div class="glowing-orb orb-1"></div>
    <div class="glowing-orb orb-2"></div>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center fw-bold" href="#">
                <i class="bi bi-bank2 text-purple me-2 fs-4"></i> SIPERBA
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="#fitur">Fitur</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#statistik">Statistik</a>
                    </li>
                    <li class="nav-item ms-lg-3">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a class="btn btn-primary px-4 rounded-pill" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard
                            </a>
                        <?php else: ?>
                            <a class="btn btn-primary px-4 rounded-pill" href="login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Login Area
                            </a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section text-center text-lg-start">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <span class="badge bg-purple bg-opacity-20 text-purple px-3 py-2 rounded-pill mb-3 fw-semibold">
                        🚀 Solusi Reservasi Kampus Cerdas
                    </span>
                    <h1 class="hero-title mb-4">Sistem Peminjaman Barang & Ruangan Kampus</h1>
                    <p class="text-secondary fs-5 mb-5">
                        Kelola boking ruangan kuliah, aula, proyektor, microphone, dan aset pendukung kegiatan akademik dengan efisien, transparan, dan terhindar dari bentrok jadwal.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start">
                        <a href="login.php" class="btn btn-primary btn-lg px-5 rounded-pill shadow-lg">
                            Mulai Meminjam <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                        <a href="#fitur" class="btn btn-secondary btn-lg px-4 rounded-pill">
                            Pelajari Fitur
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <!-- Dynamic Graphic Placeholder/Card Grid -->
                    <div class="row g-3">
                        <div class="col-6 mt-4">
                            <div class="glass-panel p-4 text-center">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="bi bi-door-open fs-3"></i>
                                </div>
                                <h5 class="fw-bold">Ruangan</h5>
                                <p class="text-secondary small mb-0">Booking aula, lab, dan ruang rapat</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="glass-panel p-4 text-center">
                                <div class="bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="bi bi-box-seam fs-3"></i>
                                </div>
                                <h5 class="fw-bold">Peralatan</h5>
                                <p class="text-secondary small mb-0">Pinjam proyektor, pointer, dan sound</p>
                            </div>
                        </div>
                        <div class="col-6 mt-3">
                            <div class="glass-panel p-4 text-center">
                                <div class="bg-warning bg-opacity-10 text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="bi bi-clock-history fs-3"></i>
                                </div>
                                <h5 class="fw-bold">Anti-Bentrok</h5>
                                <p class="text-secondary small mb-0">Validasi otomatis tumpang tindih waktu</p>
                            </div>
                        </div>
                        <div class="col-6 mt-0">
                            <div class="glass-panel p-4 text-center">
                                <div class="bg-info bg-opacity-10 text-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="bi bi-lightning-charge fs-3"></i>
                                </div>
                                <h5 class="fw-bold">Persetujuan</h5>
                                <p class="text-secondary small mb-0">Notifikasi email real-time langsung</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Features Section -->
    <section id="fitur" class="py-5 my-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold text-white mb-2">Mengapa Memilih SIPERBA?</h2>
                <p class="text-secondary">Menyediakan kontrol penuh dan efisiensi dalam satu platform modern</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="glass-panel p-5 h-100 text-center feature-box">
                        <i class="bi bi-shield-fill-check text-purple fs-1 mb-4"></i>
                        <h4 class="fw-bold mb-3">Atomik Overlapping Check</h4>
                        <p class="text-secondary mb-0">
                            Sistem secara cerdas memvalidasi bokingan ruangan sebelum disimpan, mencegah dual-booking di jam dan tanggal yang sama secara presisi.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="glass-panel p-5 h-100 text-center feature-box">
                        <i class="bi bi-arrow-left-right text-teal fs-1 mb-4"></i>
                        <h4 class="fw-bold mb-3">Manajemen Stok Aset</h4>
                        <p class="text-secondary mb-0">
                            Stok barang disesuaikan otomatis saat peminjaman disetujui. Pengembalian dengan kondisi rusak/hilang akan memotong stok permanen.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="glass-panel p-5 h-100 text-center feature-box">
                        <i class="bi bi-envelope-check text-primary fs-1 mb-4"></i>
                        <h4 class="fw-bold mb-3">Simulasi Email Instan</h4>
                        <p class="text-secondary mb-0">
                            Pimpinan menyetujui peminjaman sekali klik, dan mahasiswa langsung mendapatkan email notifikasi status peminjaman secara otomatis.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section id="statistik" class="py-5 my-5 bg-dark bg-opacity-25 border-top border-bottom border-secondary border-opacity-10">
        <div class="container">
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <h2 class="fw-extrabold text-teal display-4 mb-2"><?= $total_barang ?></h2>
                    <p class="text-secondary text-uppercase fw-semibold mb-0">Item Barang Tersedia</p>
                </div>
                <div class="col-md-4">
                    <h2 class="fw-extrabold text-purple display-4 mb-2"><?= $total_ruangan ?></h2>
                    <p class="text-secondary text-uppercase fw-semibold mb-0">Ruangan Dapat Dibooking</p>
                </div>
                <div class="col-md-4">
                    <h2 class="fw-extrabold text-blue display-4 mb-2"><?= $total_peminjaman ?></h2>
                    <p class="text-secondary text-uppercase fw-semibold mb-0">Peminjaman Berhasil</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-5 border-top border-secondary border-opacity-10">
        <div class="container text-center">
            <p class="text-secondary mb-0">&copy; 2026 SIPERBA. Dibuat dengan Antigravity AI.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
