<?php
// proses_kembali.php
require_once 'config.php';

// Proteksi akses login & role (Hanya Admin yang berhak memproses pengembalian)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// 1. PENANGANAN PENGEMBALIAN RUANGAN (Via GET Request)
if (isset($_GET['jenis']) && $_GET['jenis'] === 'ruangan' && isset($_GET['id'])) {
    $loan_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$loan_id) {
        header("Location: dashboard.php?status=gagal");
        exit;
    }

    try {
        // Selesaikan booking ruangan
        $stmt = $pdo->prepare("UPDATE peminjaman 
                               SET status = 'Selesai', tanggal_kembali = NOW() 
                               WHERE id = :id AND jenis_aset = 'ruangan' AND status = 'Disetujui'");
        $stmt->execute(['id' => $loan_id]);
        
        header("Location: dashboard.php?status=sukses_kembali");
        exit;
    } catch (PDOException $e) {
        header("Location: dashboard.php?status=gagal");
        exit;
    }
}

// 2. PENANGANAN PENGEMBALIAN BARANG (Via POST Request)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$loan_id = filter_input(INPUT_POST, 'peminjaman_id', FILTER_VALIDATE_INT);
$kondisi_kembali = $_POST['kondisi_kembali'] ?? '';

if (!$loan_id || !in_array($kondisi_kembali, ['Baik', 'Rusak', 'Hilang'])) {
    header("Location: dashboard.php?status=gagal");
    exit;
}

try {
    // Ambil data peminjaman barang
    $stmt = $pdo->prepare("SELECT * FROM peminjaman WHERE id = :id AND jenis_aset = 'barang' AND status = 'Disetujui'");
    $stmt->execute(['id' => $loan_id]);
    $loan = $stmt->fetch();

    if (!$loan) {
        // Peminjaman tidak valid atau sudah selesai diproses
        header("Location: dashboard.php?status=gagal");
        exit;
    }

    // Mulai Database Transaction (Atomic)
    $pdo->beginTransaction();

    // Update status peminjaman menjadi Selesai beserta kondisi dan tanggal kembali
    $stmt_update = $pdo->prepare("UPDATE peminjaman 
                                  SET status = 'Selesai', 
                                      kondisi_kembali = :kondisi_kembali, 
                                      tanggal_kembali = NOW() 
                                  WHERE id = :id");
    $stmt_update->execute([
        'kondisi_kembali' => $kondisi_kembali,
        'id' => $loan_id
    ]);

    // LOGIKA PENGEMBALIAN & MANAJEMEN STOK ASET BARANG
    if ($kondisi_kembali === 'Baik') {
        // Jika kondisi 'Baik', kembalikan stok barang ke jumlah semula
        $stmt_restore = $pdo->prepare("UPDATE barang SET stok = stok + :jumlah WHERE id = :barang_id");
        $stmt_restore->execute([
            'jumlah' => $loan['jumlah'],
            'barang_id' => $loan['aset_id']
        ]);
    } else {
        // Jika kondisi 'Rusak' atau 'Hilang', stok utama di tabel 'barang' TETAP berkurang secara permanen.
        // Karena stok sudah dikurangi ketika peminjaman disetujui, maka di proses pengembalian ini 
        // kita CUKUP TIDAK mengembalikan stok tersebut ke tabel barang (dibiarkan berkurang).
        // Ini memenuhi logika bisnis 'stok berkurang secara permanen'.
        
        // Kita juga bisa mencatat log kerusakan/kehilangan jika dibutuhkan, 
        // namun menyimpannya di kolom kondisi_kembali tabel peminjaman sudah mewakili audit data.
    }

    // Commit seluruh perubahan
    $pdo->commit();

    header("Location: dashboard.php?status=sukses_kembali");
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header("Location: dashboard.php?status=gagal");
    exit;
}
?>
