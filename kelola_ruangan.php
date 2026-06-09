<?php
// kelola_ruangan.php
require_once 'header.php';

// Proteksi: Hanya Admin yang boleh mengelola ruangan
if ($user_role !== 'Admin') {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

$action_form = 'add';
$edit_id = '';
$edit_nama = '';
$edit_kode = '';
$edit_kapasitas = '';
$edit_foto = '';

// 1. PROSES POST (ADD, EDIT, DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nama = trim($_POST['nama'] ?? '');
        $kode = trim($_POST['kode'] ?? '');
        $kapasitas = filter_input(INPUT_POST, 'kapasitas', FILTER_VALIDATE_INT);
        
        if (empty($nama) || empty($kode) || $kapasitas === false) {
            $error = 'Semua field wajib diisi dengan benar!';
        } else {
            try {
                // Cek kode unik
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM ruangan WHERE kode = :kode");
                $stmt->execute(['kode' => $kode]);
                if ($stmt->fetchColumn() > 0) {
                    $error = 'Kode ruangan sudah digunakan!';
                } else {
                    // Upload foto
                    $foto_nama = 'default_ruangan.png';
                    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['foto']['tmp_name'];
                        $file_name = $_FILES['foto']['name'];
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                        if (in_array($file_ext, $allowed_ext)) {
                            $foto_nama = 'rua_' . time() . '_' . uniqid() . '.' . $file_ext;
                            move_uploaded_file($file_tmp, 'uploads/' . $foto_nama);
                        } else {
                            $error = 'Format foto tidak valid! Hanya diperbolehkan JPG, JPEG, PNG, WEBP.';
                        }
                    }

                    if (empty($error)) {
                        $stmt = $pdo->prepare("INSERT INTO ruangan (nama, kode, kapasitas, foto) VALUES (:nama, :kode, :kapasitas, :foto)");
                        $stmt->execute([
                            'nama' => $nama,
                            'kode' => $kode,
                            'kapasitas' => $kapasitas,
                            'foto' => $foto_nama
                        ]);
                        $success = 'Ruangan berhasil ditambahkan!';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Kesalahan database: ' . $e->getMessage();
            }
        }
    } 
    
    elseif ($action === 'edit') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nama = trim($_POST['nama'] ?? '');
        $kode = trim($_POST['kode'] ?? '');
        $kapasitas = filter_input(INPUT_POST, 'kapasitas', FILTER_VALIDATE_INT);
        
        if (!$id || empty($nama) || empty($kode) || $kapasitas === false) {
            $error = 'Semua field wajib diisi dengan benar!';
        } else {
            try {
                // Cek kode unik kecuali untuk ruangan itu sendiri
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM ruangan WHERE kode = :kode AND id != :id");
                $stmt->execute(['kode' => $kode, 'id' => $id]);
                if ($stmt->fetchColumn() > 0) {
                    $error = 'Kode ruangan sudah digunakan!';
                } else {
                    // Ambil data foto lama
                    $stmt_old = $pdo->prepare("SELECT foto FROM ruangan WHERE id = :id");
                    $stmt_old->execute(['id' => $id]);
                    $foto_lama = $stmt_old->fetchColumn() ?: 'default_ruangan.png';

                    $foto_nama = $foto_lama;
                    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['foto']['tmp_name'];
                        $file_name = $_FILES['foto']['name'];
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                        if (in_array($file_ext, $allowed_ext)) {
                            $foto_nama = 'rua_' . time() . '_' . uniqid() . '.' . $file_ext;
                            move_uploaded_file($file_tmp, 'uploads/' . $foto_nama);
                            
                            // Hapus file lama jika bukan default
                            if ($foto_lama !== 'default_ruangan.png' && file_exists('uploads/' . $foto_lama)) {
                                unlink('uploads/' . $foto_lama);
                            }
                        } else {
                            $error = 'Format foto tidak valid!';
                        }
                    }

                    if (empty($error)) {
                        $stmt = $pdo->prepare("UPDATE ruangan SET nama = :nama, kode = :kode, kapasitas = :kapasitas, foto = :foto WHERE id = :id");
                        $stmt->execute([
                            'nama' => $nama,
                            'kode' => $kode,
                            'kapasitas' => $kapasitas,
                            'foto' => $foto_nama,
                            'id' => $id
                        ]);
                        $success = 'Ruangan berhasil diperbarui!';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Kesalahan database: ' . $e->getMessage();
            }
        }
    }
}

// 2. PROSES GET (EDIT TRIGGER & DELETE TRIGGER)
if (isset($_GET['action'])) {
    $get_action = $_GET['action'];
    $get_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($get_id) {
        if ($get_action === 'edit_mode') {
            try {
                $stmt = $pdo->prepare("SELECT * FROM ruangan WHERE id = :id");
                $stmt->execute(['id' => $get_id]);
                $ruangan_edit = $stmt->fetch();
                if ($ruangan_edit) {
                    $action_form = 'edit';
                    $edit_id = $ruangan_edit['id'];
                    $edit_nama = $ruangan_edit['nama'];
                    $edit_kode = $ruangan_edit['kode'];
                    $edit_kapasitas = $ruangan_edit['kapasitas'];
                    $edit_foto = $ruangan_edit['foto'];
                }
            } catch (PDOException $e) {
                $error = 'Kesalahan database: ' . $e->getMessage();
            }
        } 
        
        elseif ($get_action === 'delete' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            try {
                // Ambil foto ruangan untuk dihapus dari folder
                $stmt_foto = $pdo->prepare("SELECT foto FROM ruangan WHERE id = :id");
                $stmt_foto->execute(['id' => $get_id]);
                $foto = $stmt_foto->fetchColumn();
                
                if ($foto && $foto !== 'default_ruangan.png' && file_exists('uploads/' . $foto)) {
                    unlink('uploads/' . $foto);
                }

                $stmt_del = $pdo->prepare("DELETE FROM ruangan WHERE id = :id");
                $stmt_del->execute(['id' => $get_id]);
                $success = 'Ruangan berhasil dihapus!';
            } catch (PDOException $e) {
                $error = 'Kesalahan database: ' . $e->getMessage();
            }
        }
    }
}

// 3. AMBIL SEMUA DATA RUANGAN UNTUK DI TAMPILKAN
$ruangan_list = [];
try {
    $stmt = $pdo->query("SELECT * FROM ruangan ORDER BY id DESC");
    $ruangan_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Gagal memuat daftar ruangan: ' . $e->getMessage();
}
?>

<div class="container-fluid px-0">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-white mb-1">Kelola Ruangan</h2>
            <p class="text-secondary mb-0">Manajemen kapasitas ruangan kelas, aula, dan lab akademik.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success bg-success bg-opacity-10 text-success border-success border-opacity-20 alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- FORM RUANGAN (TAMBAH / EDIT) -->
        <div class="col-xl-4 col-lg-5">
            <div class="glass-panel p-4 sticky-top" style="top: 100px; z-index: 10;">
                <h5 class="fw-bold text-white mb-4">
                    <i class="bi bi-door-open text-teal me-2"></i>
                    <?= $action_form === 'edit' ? 'Edit Ruangan #' . $edit_id : 'Tambah Ruangan Baru' ?>
                </h5>

                <form action="kelola_ruangan.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action_form ?>">
                    <?php if ($action_form === 'edit'): ?>
                        <input type="hidden" name="id" value="<?= $edit_id ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="kode" class="form-label">Kode Ruangan</label>
                        <input type="text" class="form-control text-white" id="kode" name="kode" value="<?= htmlspecialchars($edit_kode) ?>" placeholder="Contoh: RUA-001" required>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Ruangan</label>
                        <input type="text" class="form-control text-white" id="nama" name="nama" value="<?= htmlspecialchars($edit_nama) ?>" placeholder="Masukkan nama ruangan" required>
                    </div>

                    <div class="mb-3">
                        <label for="kapasitas" class="form-label">Kapasitas (Orang)</label>
                        <input type="number" class="form-control text-white" id="kapasitas" name="kapasitas" value="<?= htmlspecialchars($edit_kapasitas) ?>" min="1" required>
                    </div>

                    <div class="mb-4">
                        <label for="foto" class="form-label">Foto Ruangan</label>
                        <input type="file" class="form-control text-white" id="foto" name="foto" accept="image/*">
                        <?php if ($action_form === 'edit' && !empty($edit_foto)): ?>
                            <div class="mt-2 text-center bg-dark p-2 rounded border border-secondary border-opacity-10">
                                <span class="text-secondary small d-block mb-1">Foto Saat Ini:</span>
                                <img src="uploads/<?= htmlspecialchars($edit_foto) ?>" alt="Foto" style="max-height: 80px; object-fit: contain;" class="rounded">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <?php if ($action_form === 'edit'): ?>
                            <a href="kelola_ruangan.php" class="btn btn-secondary w-50">Batal</a>
                            <button type="submit" class="btn btn-primary w-50">Update</button>
                        <?php else: ?>
                            <button type="reset" class="btn btn-secondary w-50">Reset</button>
                            <button type="submit" class="btn btn-primary w-50">Simpan</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- DAFTAR RUANGAN -->
        <div class="col-xl-8 col-lg-7">
            <div class="glass-panel p-4">
                <h5 class="fw-bold text-white mb-4"><i class="bi bi-list-ul text-teal me-2"></i> Daftar Aset Ruangan</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Kode</th>
                                <th>Nama Ruangan</th>
                                <th>Kapasitas</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ruangan_list)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-secondary">
                                        <i class="bi bi-door-open fs-2 d-block mb-3"></i> Belum ada data ruangan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ruangan_list as $r): ?>
                                    <tr>
                                        <td>
                                            <div class="rounded border border-secondary border-opacity-10 overflow-hidden bg-dark d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <?php 
                                                $path_foto = 'uploads/' . $r['foto'];
                                                if (!empty($r['foto']) && file_exists($path_foto)): 
                                                ?>
                                                    <img src="<?= $path_foto ?>" alt="Ruangan" style="width: 100%; height: 100%; object-fit: cover;">
                                                <?php else: ?>
                                                    <i class="bi bi-image text-muted fs-4"></i>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-secondary bg-opacity-20 text-secondary"><?= htmlspecialchars($r['kode']) ?></span></td>
                                        <td><strong class="text-white"><?= htmlspecialchars($r['nama']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-20 px-2.5"><?= $r['kapasitas'] ?> Orang</span>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <a href="kelola_ruangan.php?action=edit_mode&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="kelola_ruangan.php?action=delete&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus ruangan ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
