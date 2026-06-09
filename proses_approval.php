<?php
// proses_approval.php
require_once 'config.php';

// Proteksi akses login & role (Hanya Pimpinan dan Admin yang berhak menyetujui)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['Pimpinan', 'Admin'])) {
    header("Location: login.php");
    exit;
}

$loan_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$action = $_GET['action'] ?? '';

if (!$loan_id || !in_array($action, ['setuju', 'tolak'])) {
    header("Location: dashboard.php?status=gagal");
    exit;
}

try {
    // 1. Ambil data peminjaman beserta info user mahasiswa yang meminjam
    $stmt = $pdo->prepare("SELECT p.*, u.username as nama_mahasiswa, u.email as email_mahasiswa 
                           FROM peminjaman p 
                           JOIN users u ON p.user_id = u.id 
                           WHERE p.id = :id");
    $stmt->execute(['id' => $loan_id]);
    $loan = $stmt->fetch();

    if (!$loan) {
        header("Location: dashboard.php?status=gagal");
        exit;
    }

    $status_baru = ($action === 'setuju') ? 'Disetujui' : 'Ditolak';

    // Mulai Database Transaction untuk keamanan data (Atomic transaction)
    $pdo->beginTransaction();

    if ($status_baru === 'Disetujui') {
        if ($loan['jenis_aset'] === 'barang') {
            // Cek persediaan stok barang saat ini sekali lagi
            $stmt_barang = $pdo->prepare("SELECT * FROM barang WHERE id = :aset_id FOR UPDATE");
            $stmt_barang->execute(['aset_id' => $loan['aset_id']]);
            $barang = $stmt_barang->fetch();

            if (!$barang || $barang['stok'] < $loan['jumlah']) {
                // Batalkan transaksi jika stok tiba-tiba kurang
                $pdo->rollBack();
                echo "<script>
                        alert('Gagal menyetujui! Stok barang tidak mencukupi untuk disetujui.');
                        window.location.href = 'dashboard.php?status=gagal';
                      </script>";
                exit;
            }

            // Kurangi stok barang utama secara otomatis saat status disetujui
            $stmt_update_stok = $pdo->prepare("UPDATE barang SET stok = stok - :jumlah WHERE id = :aset_id");
            $stmt_update_stok->execute([
                'jumlah' => $loan['jumlah'],
                'aset_id' => $loan['aset_id']
            ]);
        }
    }

    // Update status peminjaman di database
    $stmt_update_status = $pdo->prepare("UPDATE peminjaman SET status = :status WHERE id = :id");
    $stmt_update_status->execute([
        'status' => $status_baru,
        'id' => $loan_id
    ]);

    // Commit transaksi ke database
    $pdo->commit();

    // ==========================================
    // 2. SIMULASI NOTIFIKASI EMAIL KE MAHASISWA
    // ==========================================
    $to = $loan['email_mahasiswa'];
    $subject = "Update Status Peminjaman Aset - SIPERBA";
    
    // Nama Aset
    if ($loan['jenis_aset'] === 'barang') {
        $stmt_nama = $pdo->prepare("SELECT nama FROM barang WHERE id = :id");
        $stmt_nama->execute(['id' => $loan['aset_id']]);
    } else {
        $stmt_nama = $pdo->prepare("SELECT nama FROM ruangan WHERE id = :id");
        $stmt_nama->execute(['id' => $loan['aset_id']]);
    }
    $nama_aset = $stmt_nama->fetchColumn() ?: 'Aset Kampus';

    $message = "Halo " . htmlspecialchars($loan['nama_mahasiswa']) . ",\n\n";
    $message .= "Permohonan peminjaman aset Anda telah diproses oleh Pimpinan.\n";
    $message .= "Detail Peminjaman:\n";
    $message .= "- Jenis Aset: " . ucfirst($loan['jenis_aset']) . "\n";
    $message .= "- Nama Aset: " . $nama_aset . "\n";
    $message .= "- Tanggal: " . $loan['tanggal_pinjam'] . " s/d " . $loan['tanggal_selesai'] . "\n";
    $message .= "- Waktu: " . $loan['jam_mulai'] . " - " . $loan['jam_selesai'] . "\n\n";
    $message .= "STATUS AKHIR: " . strtoupper($status_baru) . "\n\n";
    $message .= "Terima kasih,\nSistem Informasi Peminjaman Aset Kampus (SIPERBA)";

    $headers = "From: no-reply@siperba.kampus.ac.id\r\n";
    $headers .= "Reply-To: support@siperba.kampus.ac.id\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    /* 
    CATATAN CONFIG SMTP UNTUK LOCALHOST (XAMPP):
    Jika Anda menjalankan ini di localhost menggunakan XAMPP, default mail() PHP mungkin gagal 
    dikirim kecuali Anda sudah mengonfigurasi file 'php.ini' dan 'sendmail.ini' menggunakan SMTP provider (seperti Gmail).
    
    Cara Alternatif Profesional di PHP:
    Disarankan menggunakan PHPMailer melalui composer:
    1. Jalankan `composer require phpmailer/phpmailer`
    2. Import autoload.php dan gunakan class PHPMailer:
       $mail = new PHPMailer\PHPMailer\PHPMailer(true);
       $mail->isSMTP();
       $mail->Host = 'smtp.gmail.com';
       $mail->SMTPAuth = true;
       $mail->Username = 'email_anda@gmail.com';
       $mail->Password = 'app_password_anda';
       $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
       $mail->Port = 587;
       $mail->setFrom('no-reply@siperba.kampus.ac.id', 'SIPERBA');
       $mail->addAddress($loan['email_mahasiswa']);
       $mail->Subject = $subject;
       $mail->Body = $message;
       $mail->send();
    */

    // Menjalankan fungsi bawaan mail() PHP
    // Kami gunakan operator '@' untuk menyembunyikan error di localhost jika SMTP belum disetup
    @mail($to, $subject, $message, $headers);

    // Redirect ke dashboard dengan pesan sukses
    header("Location: dashboard.php?status=sukses_approval");
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header("Location: dashboard.php?status=gagal");
    exit;
}
?>
