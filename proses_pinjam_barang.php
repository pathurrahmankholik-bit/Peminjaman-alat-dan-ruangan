<?php
// proses_pinjam_barang.php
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
$barang_id = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
$jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
$tanggal_pinjam = $_POST['tanggal_pinjam'] ?? '';
$tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
// Barang tidak memerlukan jam spesifik, tapi untuk konsistensi database diisi default
$jam_mulai = '08:00:00';
$jam_selesai = '17:00:00';

// Validasi Form Input
if (!$barang_id || !$jumlah || $jumlah < 1 || empty($tanggal_pinjam) || empty($tanggal_selesai)) {
    header("Location: form_pinjam.php?error=data_tidak_lengkap");
    exit;
}

// Validasi Tanggal Pinjam tidak boleh di masa lalu
$today = date('Y-m-d');
if ($tanggal_pinjam < $today) {
    header("Location: form_pinjam.php?error=tanggal_lampau");
    exit;
}

try {
    // 1. Periksa ketersediaan stok barang terlebih dahulu
    $stmt_barang = $pdo->prepare("SELECT * FROM barang WHERE id = :id");
    $stmt_barang->execute(['id' => $barang_id]);
    $barang = $stmt_barang->fetch();

    if (!$barang) {
        header("Location: form_pinjam.php?error=barang_tidak_ditemukan");
        exit;
    }

    if ($barang['stok'] < $jumlah) {
        // Jika stok tidak mencukupi, arahkan kembali dengan error stok_kurang
        echo "<script>
                alert('Maaf, stok barang yang tersedia tidak mencukupi!');
                window.location.href = 'form_pinjam.php?error=stok_kurang';
              </script>";
        exit;
    }

    // 2. Jika stok aman, simpan data bokingan dengan status 'Menunggu'
    // Catatan: Stok utama belum dipotong. Stok hanya akan dipotong ketika Pimpinan menyetujui peminjaman ini.
    $sql_insert = "INSERT INTO peminjaman 
                    (user_id, jenis_aset, aset_id, jumlah, tanggal_pinjam, tanggal_selesai, jam_mulai, jam_selesai, status) 
                  VALUES 
                    (:user_id, 'barang', :barang_id, :jumlah, :tanggal_pinjam, :tanggal_selesai, :jam_mulai, :jam_selesai, 'Menunggu')";
                    
    $stmt_insert = $pdo->prepare($sql_insert);
    $stmt_insert->execute([
        'user_id' => $user_id,
        'barang_id' => $barang_id,
        'jumlah' => $jumlah,
        'tanggal_pinjam' => $tanggal_pinjam,
        'tanggal_selesai' => $tanggal_selesai,
        'jam_mulai' => $jam_mulai,
        'jam_selesai' => $jam_selesai
    ]);

    header("Location: dashboard.php?status=sukses_pinjam");
    exit;

} catch (PDOException $e) {
    echo "<script>
            alert('Kesalahan database: " . addslashes($e->getMessage()) . "');
            window.location.href = 'form_pinjam.php?error=db_error';
          </script>";
    exit;
}
?>
