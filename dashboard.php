<?php
// dashboard.php
require_once 'header.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// 1. Ambil Data Statistik (Menunggu, Disetujui, Ditolak, Batal, Selesai)
$stats = [
    'Menunggu' => 0,
    'Disetujui' => 0,
    'Ditolak' => 0,
    'Batal' => 0,
    'Selesai' => 0
];

$where_clause = "";
$params = [];
if ($user_role === 'Mahasiswa') {
    $where_clause = " WHERE user_id = :user_id";
    $params = ['user_id' => $user_id];
}

try {
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as jml FROM peminjaman $where_clause GROUP BY status");
    $stmt->execute($params);
    while ($row = $stmt->fetch()) {
        $stats[$row['status']] = $row['jml'];
    }
} catch (PDOException $e) {
    // Abaikan jika error
}

// 2. Ambil Daftar Peminjaman sesuai Role
$loans = [];
try {
    $sql = "SELECT p.*, u.username, u.email as user_email,
              CASE 
                WHEN p.jenis_aset = 'barang' THEN (SELECT nama FROM barang WHERE id = p.aset_id)
                WHEN p.jenis_aset = 'ruangan' THEN (SELECT nama FROM ruangan WHERE id = p.aset_id)
              END as nama_aset,
              CASE 
                WHEN p.jenis_aset = 'barang' THEN (SELECT kode FROM barang WHERE id = p.aset_id)
                WHEN p.jenis_aset = 'ruangan' THEN (SELECT kode FROM ruangan WHERE id = p.aset_id)
              END as kode_aset,
              CASE 
                WHEN p.jenis_aset = 'barang' THEN (SELECT foto FROM barang WHERE id = p.aset_id)
                WHEN p.jenis_aset = 'ruangan' THEN (SELECT foto FROM ruangan WHERE id = p.aset_id)
              END as foto_aset
            FROM peminjaman p
            JOIN users u ON p.user_id = u.id";
            
    if ($user_role === 'Mahasiswa') {
        $sql .= " WHERE p.user_id = :user_id ORDER BY p.id DESC";
        $stmt_loans = $pdo->prepare($sql);
        $stmt_loans->execute(['user_id' => $user_id]);
    } elseif ($user_role === 'Pimpinan') {
        // Pimpinan memprioritaskan yang statusnya 'Menunggu' untuk diapprove
        $sql .= " ORDER BY CASE WHEN p.status = 'Menunggu' THEN 1 ELSE 2 END, p.id DESC";
        $stmt_loans = $pdo->query($sql);
    } else {
        // Admin melihat semuanya
        $sql .= " ORDER BY p.id DESC";
        $stmt_loans = $pdo->query($sql);
    }
    $loans = $stmt_loans->fetchAll();
} catch (PDOException $e) {
    // Abaikan jika error
}
?>

<div class="container-fluid px-0">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-white mb-1">Dashboard</h2>
            <p class="text-secondary mb-0">Selamat datang di panel kendali utama Anda, <strong><?= htmlspecialchars($username) ?></strong>!</p>
        </div>
    </div>

    <!-- Alert Status Penanganan (jika dialihkan dari proses) -->
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'sukses_pinjam'): ?>
            <div class="alert alert-success bg-success bg-opacity-10 text-success border-success border-opacity-20 alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> Peminjaman berhasil diajukan! Menunggu persetujuan Pimpinan.
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['status'] == 'sukses_approval'): ?>
            <div class="alert alert-success bg-success bg-opacity-10 text-success border-success border-opacity-20 alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> Status bokingan berhasil diperbarui dan email notifikasi dikirim!
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['status'] == 'sukses_kembali'): ?>
            <div class="alert alert-success bg-success bg-opacity-10 text-success border-success border-opacity-20 alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> Pengembalian barang berhasil diproses dan stok telah disesuaikan!
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['status'] == 'sukses_cancel'): ?>
            <div class="alert alert-info bg-info bg-opacity-10 text-info border-info border-opacity-20 alert-dismissible fade show" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i> Permohonan peminjaman berhasil dibatalkan.
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['status'] == 'gagal'): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Terjadi kesalahan dalam memproses permintaan Anda!
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Statistik Grid Cards -->
    <div class="row g-4 mb-5">
        <!-- Card Menunggu -->
        <div class="col-sm-6 col-xl-3">
            <div class="glass-panel p-4 stat-card waiting h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary small text-uppercase fw-semibold">Menunggu</span>
                        <h3 class="fw-bold text-white mt-1 mb-0"><?= $stats['Menunggu'] ?></h3>
                    </div>
                    <div class="stat-icon text-warning">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Disetujui -->
        <div class="col-sm-6 col-xl-3">
            <div class="glass-panel p-4 stat-card approved h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary small text-uppercase fw-semibold">Disetujui</span>
                        <h3 class="fw-bold text-white mt-1 mb-0"><?= $stats['Disetujui'] ?></h3>
                    </div>
                    <div class="stat-icon text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Ditolak -->
        <div class="col-sm-6 col-xl-3">
            <div class="glass-panel p-4 stat-card rejected h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary small text-uppercase fw-semibold">Ditolak</span>
                        <h3 class="fw-bold text-white mt-1 mb-0"><?= $stats['Ditolak'] ?></h3>
                    </div>
                    <div class="stat-icon text-danger">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Batal / Selesai -->
        <div class="col-sm-6 col-xl-3">
            <div class="glass-panel p-4 stat-card canceled h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-secondary small text-uppercase fw-semibold">Selesai / Batal</span>
                        <h3 class="fw-bold text-white mt-1 mb-0"><?= $stats['Selesai'] + $stats['Batal'] ?></h3>
                    </div>
                    <div class="stat-icon text-muted">
                        <i class="bi bi-archive"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Section -->
    <div class="row">
        <div class="col-12">
            <div class="glass-panel p-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-white mb-1">
                            <?php 
                            if ($user_role === 'Mahasiswa') echo 'Riwayat Peminjaman Saya';
                            elseif ($user_role === 'Pimpinan') echo 'Persetujuan Peminjaman';
                            else echo 'Manajemen Semua Peminjaman';
                            ?>
                        </h4>
                        <p class="text-secondary small mb-0">Daftar transaksi boking ruangan dan peminjaman inventaris kampus.</p>
                    </div>
                    
                    <?php if ($user_role === 'Mahasiswa'): ?>
                        <a href="form_pinjam.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Buat Booking Baru
                        </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th># ID</th>
                                <th>Aset / Kode</th>
                                <?php if ($user_role !== 'Mahasiswa'): ?>
                                    <th>Peminjam (Mahasiswa)</th>
                                <?php endif; ?>
                                <th>Tanggal Pinjam</th>
                                <th>Durasi/Jam</th>
                                <th>Status</th>
                                <th>Kondisi Kembali</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($loans)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-secondary">
                                        <i class="bi bi-inbox fs-2 d-block mb-3"></i> Belum ada data peminjaman saat ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($loans as $loan): ?>
                                    <tr>
                                        <td><strong>#<?= $loan['id'] ?></strong></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-dark rounded p-2 me-3 text-center d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border: 1px solid var(--card-border);">
                                                    <?php if ($loan['jenis_aset'] === 'barang'): ?>
                                                        <i class="bi bi-box-seam text-purple fs-4"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-door-open text-teal fs-4"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <span class="d-block fw-bold text-white"><?= htmlspecialchars($loan['nama_aset'] ?? 'Aset Terhapus') ?></span>
                                                    <span class="badge bg-secondary bg-opacity-20 text-secondary small" style="font-size: 0.7rem;">
                                                        <?= htmlspecialchars($loan['kode_aset'] ?? '-') ?> &bull; <?= ucfirst($loan['jenis_aset']) ?> <?= $loan['jenis_aset'] === 'barang' ? '(Jml: ' . $loan['jumlah'] . ')' : '' ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <?php if ($user_role !== 'Mahasiswa'): ?>
                                            <td>
                                                <span class="d-block fw-semibold text-white"><?= htmlspecialchars($loan['username']) ?></span>
                                                <span class="text-secondary small" style="font-size: 0.75rem;"><?= htmlspecialchars($loan['user_email']) ?></span>
                                            </td>
                                        <?php endif; ?>
                                        <td>
                                            <span class="d-block text-white"><?= tanggalIndo($loan['tanggal_pinjam']) ?></span>
                                            <span class="text-muted small" style="font-size: 0.75rem;">s/d <?= tanggalIndo($loan['tanggal_selesai']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-dark border border-secondary border-opacity-25 text-light px-2.5 py-1.5 rounded" style="font-size: 0.75rem;">
                                                <i class="bi bi-clock me-1 text-purple"></i> <?= substr($loan['jam_mulai'], 0, 5) ?> - <?= substr($loan['jam_selesai'], 0, 5) ?>
                                            </span>
                                        </td>
                                        <td><?= statusBadge($loan['status']) ?></td>
                                        <td>
                                            <?php 
                                            if ($loan['kondisi_kembali'] === 'Baik') {
                                                echo '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-2 py-1"><i class="bi bi-emoji-smile me-1"></i> Baik</span>';
                                            } elseif ($loan['kondisi_kembali'] === 'Rusak') {
                                                echo '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-20 px-2 py-1"><i class="bi bi-emoji-frown me-1"></i> Rusak</span>';
                                            } elseif ($loan['kondisi_kembali'] === 'Hilang') {
                                                echo '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-20 px-2 py-1"><i class="bi bi-emoji-angry me-1"></i> Hilang</span>';
                                            } else {
                                                echo '<span class="text-muted small">-</span>';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-end">
                                            <!-- Aksi Mahasiswa -->
                                            <?php if ($user_role === 'Mahasiswa' && $loan['status'] === 'Menunggu'): ?>
                                                <a href="proses_cancel.php?id=<?= $loan['id'] ?>" class="btn btn-sm btn-outline-danger rounded" onclick="return confirm('Apakah Anda yakin ingin membatalkan booking ini?')">
                                                    <i class="bi bi-x-circle me-1"></i> Batal
                                                </a>
                                            <?php endif; ?>

                                            <!-- Aksi Pimpinan (Approval) -->
                                            <?php if ($user_role === 'Pimpinan' && $loan['status'] === 'Menunggu'): ?>
                                                <div class="btn-group">
                                                    <a href="proses_approval.php?id=<?= $loan['id'] ?>&action=setuju" class="btn btn-sm btn-success d-inline-flex align-items-center">
                                                        <i class="bi bi-check-lg me-1"></i> Setuju
                                                    </a>
                                                    <a href="proses_approval.php?id=<?= $loan['id'] ?>&action=tolak" class="btn btn-sm btn-danger d-inline-flex align-items-center">
                                                        <i class="bi bi-x-lg me-1"></i> Tolak
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Aksi Admin (Pengembalian Barang) -->
                                            <?php if ($user_role === 'Admin' && $loan['status'] === 'Disetujui'): ?>
                                                <?php if ($loan['jenis_aset'] === 'barang'): ?>
                                                    <!-- Tombol Buka Modal Pengembalian Barang -->
                                                    <button type="button" class="btn btn-sm btn-teal btn-kembali-barang" 
                                                            data-id="<?= $loan['id'] ?>" 
                                                            data-nama="<?= htmlspecialchars($loan['nama_aset']) ?>" 
                                                            data-jumlah="<?= $loan['jumlah'] ?>"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalKembali">
                                                        <i class="bi bi-arrow-left-right me-1"></i> Kembalikan
                                                    </button>
                                                <?php else: ?>
                                                    <!-- Selesaikan bokingan ruangan langsung -->
                                                    <a href="proses_kembali.php?id=<?= $loan['id'] ?>&jenis=ruangan" class="btn btn-sm btn-outline-info" onclick="return confirm('Apakah ruangan ini sudah selesai digunakan?')">
                                                        <i class="bi bi-check-all me-1"></i> Selesaikan
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>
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

<!-- Modal Dialog Pengembalian Aset (Khusus Admin) -->
<?php if ($user_role === 'Admin'): ?>
<div class="modal fade" id="modalKembali" tabindex="-1" aria-labelledby="modalKembaliLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-panel text-white" style="background: rgba(15, 23, 42, 0.95); border: 1px solid var(--card-border);">
            <div class="modal-header border-secondary border-opacity-10">
                <h5 class="modal-title fw-bold" id="modalKembaliLabel"><i class="bi bi-arrow-left-right text-teal me-2"></i> Proses Pengembalian Barang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="proses_kembali.php" method="POST">
                <div class="modal-body">
                    <!-- ID Peminjaman Hidden -->
                    <input type="hidden" name="peminjaman_id" id="modal_loan_id">
                    <input type="hidden" name="jenis" value="barang">
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary">Nama Barang</label>
                        <input type="text" class="form-control bg-dark border-0 text-white" id="modal_barang_nama" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary">Jumlah Dipinjam</label>
                        <input type="text" class="form-control bg-dark border-0 text-white" id="modal_barang_jumlah" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="kondisi" class="form-label">Kondisi Pengembalian</label>
                        <select class="form-select text-white" id="kondisi" name="kondisi_kembali" required style="background-color: #0f172a;">
                            <option value="" disabled selected>-- Pilih Kondisi Aset --</option>
                            <option value="Baik" class="text-success">Baik (Kembalikan ke Stok Utama)</option>
                            <option value="Rusak" class="text-warning">Rusak (Potong Stok Utama Secara Permanen)</option>
                            <option value="Hilang" class="text-danger">Hilang (Potong Stok Utama Secara Permanen)</option>
                        </select>
                    </div>
                    
                    <p class="text-secondary small mt-3"><i class="bi bi-info-circle me-1"></i> Catatan: Jika kondisi <strong>Rusak</strong> atau <strong>Hilang</strong>, jumlah stok utama di tabel barang tidak akan bertambah kembali secara otomatis.</p>
                </div>
                <div class="modal-footer border-secondary border-opacity-10">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal px-4">Proses Pengembalian</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // JS Event Listener untuk memasukkan data baris tabel ke modal pengembalian
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll('.btn-kembali-barang');
        buttons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const nama = this.getAttribute('data-nama');
                const jumlah = this.getAttribute('data-jumlah');
                
                document.getElementById('modal_loan_id').value = id;
                document.getElementById('modal_barang_nama').value = nama;
                document.getElementById('modal_barang_jumlah').value = jumlah + ' Unit';
            });
        });
    });
</script>
<?php endif; ?>

<?php
require_once 'footer.php';
?>
