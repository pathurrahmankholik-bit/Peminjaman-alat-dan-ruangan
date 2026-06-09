<?php
// proses_pinjam_ruangan.php
require_once 'config.php';

// Proteksi akses login & role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Mahasiswa') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: form_pinjam.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$ruangan_id = filter_input(INPUT_POST, 'ruangan_id', FILTER_VALIDATE_INT);
$tanggal_pinjam = $_POST['tanggal_pinjam'] ?? '';
$tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
$jam_mulai = $_POST['jam_mulai'] ?? '';
$jam_selesai = $_POST['jam_selesai'] ?? '';

// Validasi Form Input
if (!$ruangan_id || empty($tanggal_pinjam) || empty($tanggal_selesai) || empty($jam_mulai) || empty($jam_selesai)) {
    header("Location: form_pinjam.php?error=data_tidak_lengkap");
    exit;
}

// Validasi Tanggal Pinjam tidak boleh di masa lalu
$today = date('Y-m-d');
if ($tanggal_pinjam < $today) {
    header("Location: form_pinjam.php?error=tanggal_lampau");
    exit;
}

// Validasi Jam Mulai harus lebih kecil dari Jam Selesai
if ($jam_mulai >= $jam_selesai) {
    header("Location: form_pinjam.php?error=waktu_tidak_valid");
    exit;
}

try {
    // LOGIKA VALIDASI BENTROK JADWAL ATOMIK
    // Query untuk memeriksa apakah ada booking ruangan yang bertabrakan di tanggal yang sama
    // dengan status 'Menunggu' atau 'Disetujui'
    $sql_check = "SELECT COUNT(*) FROM peminjaman 
                  WHERE jenis_aset = 'ruangan' 
                    AND aset_id = :ruangan_id 
                    AND tanggal_pinjam = :tanggal_pinjam 
                    AND status IN ('Menunggu', 'Disetujui')
                    AND (:jam_mulai < jam_selesai AND :jam_selesai > jam_mulai)";
                    
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute([
        'ruangan_id' => $ruangan_id,
        'tanggal_pinjam' => $tanggal_pinjam,
        'jam_mulai' => $jam_mulai,
        'jam_selesai' => $jam_selesai
    ]);
    
    $bentrok = $stmt_check->fetchColumn();
    
    if ($bentrok > 0) {
        // Jika ada bentrok, batalkan proses dan munculkan alert JavaScript, lalu redirect kembali
        echo "<script>
                alert('Maaf, ruangan sudah digunakan pada waktu tersebut!');
                window.location.href = 'form_pinjam.php?error=bentrok';
              </script>";
        exit;
    }

    // Jika tidak bentrok, simpan ke database dengan status default 'Menunggu'
    $sql_insert = "INSERT INTO peminjaman 
                    (user_id, jenis_aset, aset_id, jumlah, tanggal_pinjam, tanggal_selesai, jam_mulai, jam_selesai, status) 
                  VALUES 
                    (:user_id, 'ruangan', :ruangan_id, 1, :tanggal_pinjam, :tanggal_selesai, :jam_mulai, :jam_selesai, 'Menunggu')";
                    
    $stmt_insert = $pdo->prepare($sql_insert);
    $stmt_insert->execute([
        'user_id' => $user_id,
        'ruangan_id' => $ruangan_id,
        'tanggal_pinjam' => $tanggal_pinjam,
        'tanggal_selesai' => $tanggal_selesai,
        'jam_mulai' => $jam_mulai,
        'jam_selesai' => $jam_selesai
    ]);

    // Berhasil disimpan
    header("Location: dashboard.php?status=sukses_pinjam");
    exit;

} catch (PDOException $e) {
    // Tampilkan alert error jika query database bermasalah
    echo "<script>
            alert('Kesalahan database: " . addslashes($e->getMessage()) . "');
            window.location.href = 'form_pinjam.php?error=db_error';
          </script>";
    exit;
}
?>
