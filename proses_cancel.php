<?php
// proses_cancel.php
require_once 'config.php';

// Proteksi akses login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$loan_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

if (!$loan_id) {
    header("Location: dashboard.php?status=gagal");
    exit;
}

try {
    // Cari data peminjaman terlebih dahulu
    $stmt = $pdo->prepare("SELECT * FROM peminjaman WHERE id = :id");
    $stmt->execute(['id' => $loan_id]);
    $loan = $stmt->fetch();

    if (!$loan) {
        header("Location: dashboard.php?status=gagal");
        exit;
    }

    // Pastikan hanya pemilik peminjaman (Mahasiswa) atau Admin yang bisa membatalkan, 
    // dan hanya bisa dibatalkan jika statusnya masih 'Menunggu'
    if (($user_role === 'Mahasiswa' && $loan['user_id'] == $user_id && $loan['status'] === 'Menunggu') || $user_role === 'Admin') {
        
        $update = $pdo->prepare("UPDATE peminjaman SET status = 'Batal' WHERE id = :id");
        $update->execute(['id' => $loan_id]);

        header("Location: dashboard.php?status=sukses_cancel");
        exit;
    } else {
        // Tidak memiliki otorisasi atau status bukan 'Menunggu'
        header("Location: dashboard.php?status=gagal");
        exit;
    }

} catch (PDOException $e) {
    header("Location: dashboard.php?status=gagal");
    exit;
}
?>
