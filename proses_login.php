<?php
// proses_login.php
require_once 'config.php';

// Proteksi agar hanya memproses method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    header("Location: login.php?error=invalid");
    exit;
}

try {
    // Cari user di database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    // Verifikasi password (menggunakan hash Bcrypt aman)
    if ($user && password_verify($password, $user['password'])) {
        // Set Session data
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];

        // Redirect ke dashboard utama
        header("Location: dashboard.php");
        exit;
    } else {
        // Gagal login
        header("Location: login.php?error=invalid");
        exit;
    }
} catch (PDOException $e) {
    // Error database
    header("Location: login.php?error=db_error");
    exit;
}
?>
