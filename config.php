<?php
// config.php
// Konfigurasi Database & Global Helper

// Mulai session jika belum aktif
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Zona Waktu
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi Koneksi
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_peminjaman';

try {
    // 1. Hubungkan ke MySQL Server terlebih dahulu (tanpa memilih DB untuk cek keberadaannya)
    $pdo_setup = new PDO("mysql:host=$db_host", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    // Buat database jika belum ada
    $pdo_setup->exec("CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    
    // 2. Hubungkan ke database sesungguhnya
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 3. Pastikan Tabel-tabel Terbentuk (Auto-Migrations)
    // Ini membantu pengguna agar aplikasi langsung bisa dijalankan tanpa harus import SQL manual jika terburu-buru
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('Admin', 'Pimpinan', 'Mahasiswa') NOT NULL,
            email VARCHAR(100) NOT NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS barang (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            kode VARCHAR(50) NOT NULL UNIQUE,
            stok INT NOT NULL DEFAULT 0,
            harga DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
            foto VARCHAR(255) NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ruangan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            kode VARCHAR(50) NOT NULL UNIQUE,
            kapasitas INT NOT NULL DEFAULT 0,
            foto VARCHAR(255) NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS peminjaman (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            jenis_aset ENUM('barang', 'ruangan') NOT NULL,
            aset_id INT NOT NULL,
            jumlah INT NOT NULL DEFAULT 1,
            tanggal_pinjam DATE NOT NULL,
            tanggal_selesai DATE NOT NULL,
            jam_mulai TIME NOT NULL,
            jam_selesai TIME NOT NULL,
            status ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Batal', 'Selesai') NOT NULL DEFAULT 'Menunggu',
            kondisi_kembali ENUM('Baik', 'Rusak', 'Hilang') NULL,
            tanggal_kembali DATETIME NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 4. Auto-Seed Data Pengguna jika masih kosong
    $check_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($check_users == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, email) VALUES (:username, :password, :role, :email)");
        
        $default_users = [
            [
                'username' => 'admin',
                'password' => password_hash('admin', PASSWORD_DEFAULT),
                'role' => 'Admin',
                'email' => 'admin@kampus.ac.id'
            ],
            [
                'username' => 'pimpinan',
                'password' => password_hash('pimpinan', PASSWORD_DEFAULT),
                'role' => 'Pimpinan',
                'email' => 'pimpinan@kampus.ac.id'
            ],
            [
                'username' => 'mahasiswa',
                'password' => password_hash('mahasiswa', PASSWORD_DEFAULT),
                'role' => 'Mahasiswa',
                'email' => 'mahasiswa@student.kampus.ac.id'
            ]
        ];

        foreach ($default_users as $u) {
            $stmt->execute($u);
        }
    }

    // 5. Auto-Seed Barang jika masih kosong
    $check_barang = $pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();
    if ($check_barang == 0) {
        $stmt = $pdo->prepare("INSERT INTO barang (nama, kode, stok, harga, foto) VALUES (:nama, :kode, :stok, :harga, :foto)");
        $default_barang = [
            ['nama' => 'Proyektor Epson EB-X400', 'kode' => 'BRG-001', 'stok' => 5, 'harga' => 6500000.00, 'foto' => 'proyektor.png'],
            ['nama' => 'Microphone Wireless Shure', 'kode' => 'BRG-002', 'stok' => 10, 'harga' => 1500000.00, 'foto' => 'microphone.png'],
            ['nama' => 'Pointer Presentasi Logitech', 'kode' => 'BRG-003', 'stok' => 15, 'harga' => 350000.00, 'foto' => 'pointer.png']
        ];
        foreach ($default_barang as $b) {
            $stmt->execute($b);
        }
    }

    // 6. Auto-Seed Ruangan jika masih kosong
    $check_ruangan = $pdo->query("SELECT COUNT(*) FROM ruangan")->fetchColumn();
    if ($check_ruangan == 0) {
        $stmt = $pdo->prepare("INSERT INTO ruangan (nama, kode, kapasitas, foto) VALUES (:nama, :kode, :kapasitas, :foto)");
        $default_ruangan = [
            ['nama' => 'Aula Gedung Rektorat Lt. 3', 'kode' => 'RUA-001', 'kapasitas' => 200, 'foto' => 'aula.png'],
            ['nama' => 'Laboratorium Komputer Terpadu', 'kode' => 'RUA-002', 'kapasitas' => 40, 'foto' => 'lab_komputer.png'],
            ['nama' => 'Ruang Rapat Senat', 'kode' => 'RUA-003', 'kapasitas' => 30, 'foto' => 'ruang_rapat.png']
        ];
        foreach ($default_ruangan as $r) {
            $stmt->execute($r);
        }
    }

} catch (PDOException $e) {
    // Tampilan Error yang cantik jika database gagal terhubung
    die("
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Database Connection Error</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>
            body {
                background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
                color: #f8fafc;
                font-family: 'Inter', sans-serif;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .error-card {
                background: rgba(30, 41, 59, 0.7);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 16px;
                padding: 2.5rem;
                max-width: 550px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
                text-align: center;
            }
            .error-icon {
                font-size: 4rem;
                color: #ef4444;
                margin-bottom: 1rem;
            }
        </style>
    </head>
    <body>
        <div class='error-card'>
            <div class='error-icon'>⚠️</div>
            <h3 class='mb-3 text-danger'>Koneksi Database Gagal</h3>
            <p class='text-secondary'>Sistem tidak dapat terhubung ke MySQL Server lokal Anda. Pastikan XAMPP (Apache dan MySQL) sudah dijalankan.</p>
            <div class='alert alert-dark text-start border-secondary mb-0'>
                <code>Error: " . htmlspecialchars($e->getMessage()) . "</code>
            </div>
            <hr class='my-4 border-secondary'>
            <p class='text-muted small mb-0'>Harap konfigurasikan akun database Anda di file <code>config.php</code>.</p>
        </div>
    </body>
    </html>
    ");
}

// Global Helpers
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function tanggalIndo($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function statusBadge($status) {
    switch ($status) {
        case 'Menunggu':
            return '<span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="bi bi-clock-history me-1"></i> Menunggu</span>';
        case 'Disetujui':
            return '<span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i> Disetujui</span>';
        case 'Ditolak':
            return '<span class="badge bg-danger px-3 py-2 rounded-pill"><i class="bi bi-x-circle-fill me-1"></i> Ditolak</span>';
        case 'Batal':
            return '<span class="badge bg-secondary px-3 py-2 rounded-pill"><i class="bi bi-slash-circle me-1"></i> Batal</span>';
        case 'Selesai':
            return '<span class="badge bg-info text-dark px-3 py-2 rounded-pill"><i class="bi bi-archive-fill me-1"></i> Selesai</span>';
        default:
            return '<span class="badge bg-light text-dark px-3 py-2 rounded-pill">' . $status . '</span>';
    }
}
?>
