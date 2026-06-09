<?php
// form_pinjam.php
require_once 'header.php';

// Hanya Mahasiswa yang boleh mengakses form booking
if ($user_role !== 'Mahasiswa') {
    header("Location: dashboard.php");
    exit;
}

// Ambil data barang yang stoknya > 0
$list_barang = [];
try {
    $stmt = $pdo->query("SELECT * FROM barang WHERE stok > 0 ORDER BY nama ASC");
    $list_barang = $stmt->fetchAll();
} catch (PDOException $e) {
    // Abaikan
}

// Ambil data semua ruangan
$list_ruangan = [];
try {
    $stmt = $pdo->query("SELECT * FROM ruangan ORDER BY nama ASC");
    $list_ruangan = $stmt->fetchAll();
} catch (PDOException $e) {
    // Abaikan
}
?>

<div class="container-fluid px-0">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-white mb-1">Buat Booking Baru</h2>
            <p class="text-secondary mb-0">Silakan isi formulir di bawah ini untuk meminjam barang atau boking ruangan kampus.</p>
        </div>
    </div>

    <!-- Tampilkan Alert Gagal (jika ada bentrok atau stok habis) -->
    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] == 'bentrok'): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>Maaf, ruangan sudah digunakan pada waktu tersebut! Harap pilih waktu atau ruangan lain.</div>
            </div>
        <?php elseif ($_GET['error'] == 'stok_kurang'): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>Maaf, stok barang yang diminta tidak mencukupi atau habis!</div>
            </div>
        <?php elseif ($_GET['error'] == 'waktu_tidak_valid'): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>Waktu yang diinput tidak valid! Pastikan jam mulai lebih awal dari jam selesai.</div>
            </div>
        <?php elseif ($_GET['error'] == 'tanggal_lampau'): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>Tanggal peminjaman tidak boleh di masa lampau!</div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>Terjadi kesalahan dalam memproses peminjaman Anda. Harap coba lagi.</div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="glass-panel p-5">
                <h4 class="fw-bold text-white mb-4"><i class="bi bi-journal-plus text-purple me-2"></i> Formulir Pengajuan</h4>
                
                <!-- Form action diatur dinamis oleh JavaScript -->
                <form id="formBooking" action="proses_pinjam_barang.php" method="POST">
                    
                    <!-- Pilihan Jenis Aset -->
                    <div class="mb-4">
                        <label class="form-label">Jenis Aset</label>
                        <div class="d-flex gap-4 mt-2">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="jenis_aset" id="radioBarang" value="barang" checked>
                                <label class="form-check-label text-white" for="radioBarang">
                                    <i class="bi bi-box-seam text-purple me-1"></i> Inventaris / Barang
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="jenis_aset" id="radioRuangan" value="ruangan">
                                <label class="form-check-label text-white" for="radioRuangan">
                                    <i class="bi bi-door-open text-teal me-1"></i> Ruangan Kampus
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Input Pilihan Barang (Muncul jika jenis_aset = barang) -->
                    <div class="mb-4" id="divPilihBarang">
                        <label for="barang_id" class="form-label">Pilih Barang</label>
                        <select class="form-select text-white" id="barang_id" name="barang_id" required style="background-color: #0f172a;">
                            <option value="" disabled selected>-- Pilih Barang --</option>
                            <?php foreach ($list_barang as $b): ?>
                                <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok'] ?>" data-harga="<?= $b['harga'] ?>">
                                    <?= htmlspecialchars($b['nama']) ?> (Stok: <?= $b['stok'] ?> unit)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Input Pilihan Ruangan (Tersembunyi secara default) -->
                    <div class="mb-4 d-none" id="divPilihRuangan">
                        <label for="ruangan_id" class="form-label">Pilih Ruangan</label>
                        <select class="form-select text-white" id="ruangan_id" name="ruangan_id" style="background-color: #0f172a;">
                            <option value="" disabled selected>-- Pilih Ruangan --</option>
                            <?php foreach ($list_ruangan as $r): ?>
                                <option value="<?= $r['id'] ?>" data-kapasitas="<?= $r['kapasitas'] ?>">
                                    <?= htmlspecialchars($r['nama']) ?> (Kapasitas: <?= $r['kapasitas'] ?> Orang)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Jumlah Pinjam (Hanya untuk Barang) -->
                    <div class="mb-4" id="divJumlah">
                        <label for="jumlah" class="form-label">Jumlah Pinjam</label>
                        <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" value="1" required>
                        <div class="form-text text-secondary">Pastikan jumlah tidak melebihi stok yang tersedia.</div>
                    </div>

                    <!-- Rentang Tanggal Peminjaman -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="tanggal_pinjam" class="form-label">Tanggal Pinjam</label>
                            <input type="date" class="form-control" id="tanggal_pinjam" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <!-- Rentang Waktu (Jam Mulai & Selesai) -->
                    <div class="row mb-5">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="jam_mulai" class="form-label">Jam Mulai</label>
                            <input type="time" class="form-control" id="jam_mulai" name="jam_mulai" value="08:00" required>
                        </div>
                        <div class="col-md-6">
                            <label for="jam_selesai" class="form-label">Jam Selesai</label>
                            <input type="time" class="form-control" id="jam_selesai" name="jam_selesai" value="10:00" required>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-flex gap-3 justify-content-end">
                        <a href="dashboard.php" class="btn btn-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-5">Ajukan Peminjaman <i class="bi bi-send ms-1"></i></button>
                    </div>

                </form>
            </div>
        </div>

        <!-- Right Side Panel Info -->
        <div class="col-lg-4 mt-4 mt-lg-0">
            <div class="glass-panel p-4 mb-4">
                <h5 class="fw-bold text-white mb-3"><i class="bi bi-info-circle text-teal me-2"></i> Petunjuk Booking</h5>
                <ul class="text-secondary small ps-3 mb-0" style="line-height: 1.7;">
                    <li class="mb-2"><strong>Waktu Booking:</strong> Pengajuan boking ruangan diwajibkan untuk menginput jam mulai dan selesai secara akurat.</li>
                    <li class="mb-2"><strong>Validasi Bentrok:</strong> Peminjaman ruangan akan diverifikasi secara real-time. Jika bentrok dengan peminjaman disetujui lainnya, peminjaman akan dibatalkan otomatis.</li>
                    <li class="mb-2"><strong>Status Approval:</strong> Semua peminjaman yang diajukan berstatus <strong>Menunggu</strong> dan memerlukan persetujuan Pimpinan secara langsung sebelum stok berkurang atau ruangan dibooking.</li>
                    <li><strong>Pengembalian Aset:</strong> Harap kembalikan barang dalam kondisi baik agar tidak mengurangi persediaan stok kampus secara permanen.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const radioBarang = document.getElementById('radioBarang');
        const radioRuangan = document.getElementById('radioRuangan');
        
        const divPilihBarang = document.getElementById('divPilihBarang');
        const divPilihRuangan = document.getElementById('divPilihRuangan');
        const divJumlah = document.getElementById('divJumlah');
        
        const selectBarang = document.getElementById('barang_id');
        const selectRuangan = document.getElementById('ruangan_id');
        const inputJumlah = document.getElementById('jumlah');
        const formBooking = document.getElementById('formBooking');

        // Event listener saat memilih "Barang" atau "Ruangan"
        radioBarang.addEventListener('change', function() {
            if (this.checked) {
                // Tampilkan input barang, sembunyikan ruangan
                divPilihBarang.classList.remove('d-none');
                divPilihRuangan.classList.add('d-none');
                divJumlah.classList.remove('d-none');
                
                // Ubah action form ke pemrosesan barang
                formBooking.action = 'proses_pinjam_barang.php';
                
                // Set required attribute
                selectBarang.required = true;
                selectRuangan.required = false;
                inputJumlah.required = true;
                
                // Reset select ruangan
                selectRuangan.value = '';
            }
        });

        radioRuangan.addEventListener('change', function() {
            if (this.checked) {
                // Tampilkan input ruangan, sembunyikan barang
                divPilihBarang.classList.add('d-none');
                divPilihRuangan.classList.remove('d-none');
                divJumlah.classList.add('d-none');
                
                // Ubah action form ke pemrosesan ruangan
                formBooking.action = 'proses_pinjam_ruangan.php';
                
                // Set required attribute
                selectBarang.required = false;
                selectRuangan.required = true;
                inputJumlah.required = false;
                
                // Reset select barang
                selectBarang.value = '';
            }
        });
    });
</script>

<?php
require_once 'footer.php';
?>
