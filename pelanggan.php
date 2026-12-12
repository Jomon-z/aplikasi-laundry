<?php 
require_once 'koneksi.php';

$pesan = '';
$tipePesan = '';

// Proses Tambah Pelanggan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama   = trim($_POST['nama_pelanggan'] ?? '');
    $hp     = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $status = $_POST['status_member'] ?? 'Non-Member';

    if ($nama === '' || $hp === '') {
        $pesan = 'Nama dan Nomor HP wajib diisi!';
        $tipePesan = 'danger';
    } else {
        $idPelanggan = generateIdPelanggan($pdo, $status);
        try {
            $stmt = $pdo->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, status_member) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$idPelanggan, $nama, $hp, $alamat, $status]);
            $pesan = "Pelanggan berhasil ditambahkan dengan ID: <b>{$idPelanggan}</b>";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal menyimpan: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Edit Pelanggan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id     = trim($_POST['id_pelanggan'] ?? '');
    $nama   = trim($_POST['nama_pelanggan'] ?? '');
    $hp     = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $status = $_POST['status_member'] ?? 'Non-Member';

    if ($id === '' || $nama === '' || $hp === '') {
        $pesan = 'Semua field wajib diisi!';
        $tipePesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ?, alamat = ?, status_member = ? WHERE id_pelanggan = ?");
            $stmt->execute([$nama, $hp, $alamat, $status, $id]);
            $pesan = "Data pelanggan {$id} berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal update: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Hapus Pelanggan
if (isset($_GET['hapus'])) {
    $idHapus = $_GET['hapus'];
    // Cek apakah ada riwayat transaksi
    $cek = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = ?");
    $cek->execute([$idHapus]);
    if ($cek->fetchColumn() > 0) {
        $pesan = "Pelanggan {$idHapus} tidak dapat dihapus karena memiliki riwayat transaksi!";
        $tipePesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
            $stmt->execute([$idHapus]);
            $pesan = "Pelanggan {$idHapus} berhasil dihapus!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal menghapus: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Pencarian Pelanggan
$cari = trim($_GET['cari'] ?? '');
if ($cari !== '') {
    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan LIKE ? OR nama_pelanggan LIKE ? OR no_hp LIKE ? ORDER BY created_at DESC");
    $stmt->execute(["%$cari%", "%$cari%", "%$cari%"]);
    $dataPelanggan = $stmt->fetchAll();
} else {
    $dataPelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY created_at DESC")->fetchAll();
}

include 'components/header.php'; 
include 'components/sidebar.php'; 
?>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Data Pelanggan</h3>
            <p class="text-muted small mb-0">Kelola master data pelanggan dan keanggotaan member laundry.</p>
        </div>
        <button type="button" class="btn btn-primary fw-bold px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPelanggan">
            <i class="bi bi-person-plus-fill me-1"></i> + Tambah Pelanggan
        </button>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= $pesan ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- CARD TABEL & FILTER PENCARIAN -->
    <div class="card shadow-sm border-0">
        <!-- Header Card: Judul & Form Pencarian Terintegrasi -->
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-people-fill text-primary fs-5"></i>
                <h6 class="fw-bold mb-0 text-dark">Daftar Pelanggan</h6>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size: 0.78rem;">
                    <?= count($dataPelanggan) ?> Data
                </span>
            </div>

            <!-- Input Pencarian Menyatu & Rapi -->
            <form method="GET" action="pelanggan.php" class="d-flex align-items-center" style="max-width: 420px; width: 100%;">
                <div class="input-group shadow-sm w-100">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="cari" class="form-control border-start-0 ps-0" placeholder="Cari ID, Nama, atau No. HP..." value="<?= htmlspecialchars($cari) ?>">
                    <button type="submit" class="btn btn-primary fw-semibold px-3">Cari</button>
                    <?php if ($cari !== ''): ?>
                        <a href="pelanggan.php" class="btn btn-outline-secondary" title="Reset Pencarian">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 170px;">ID Pelanggan</th>
                            <th>Nama Pelanggan</th>
                            <th style="width: 160px;">No. HP / WA</th>
                            <th>Alamat</th>
                            <th style="width: 220px; min-width: 220px;">Status Member</th>
                            <th class="text-end pe-4" style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataPelanggan)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <span class="fw-semibold">Belum ada data pelanggan yang terdaftar.</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dataPelanggan as $p): ?>
                                <tr>
                                    <td class="ps-4 font-monospace fw-bold text-primary">
                                        <?= htmlspecialchars($p['id_pelanggan']) ?>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?= htmlspecialchars($p['nama_pelanggan']) ?>
                                    </td>
                                    <td>
                                        <i class="bi bi-whatsapp text-success me-1"></i>
                                        <?= htmlspecialchars($p['no_hp']) ?>
                                    </td>
                                    <td class="text-secondary small">
                                        <?= htmlspecialchars($p['alamat'] ?: '-') ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($p['status_member'] === 'Member'): ?>
                                            <span class="badge-member">
                                                <i class="bi bi-star-fill me-1 text-warning"></i>Member (Diskon 5%)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-non-member">
                                                Non-Member
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary btn-edit fw-semibold" 
                                                    data-id="<?= htmlspecialchars($p['id_pelanggan']) ?>"
                                                    data-nama="<?= htmlspecialchars($p['nama_pelanggan']) ?>"
                                                    data-hp="<?= htmlspecialchars($p['no_hp']) ?>"
                                                    data-alamat="<?= htmlspecialchars($p['alamat']) ?>"
                                                    data-status="<?= htmlspecialchars($p['status_member']) ?>"
                                                    title="Edit Data">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </button>
                                            <a href="pelanggan.php?hapus=<?= urlencode($p['id_pelanggan']) ?>" 
                                               class="btn btn-outline-danger fw-semibold" 
                                               data-confirm-delete="<?= htmlspecialchars($p['nama_pelanggan'], ENT_QUOTES, 'UTF-8') ?>"
                                               title="Hapus Data">
                                                <i class="bi bi-trash3 me-1"></i>Hapus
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

<!-- MODAL TAMBAH PELANGGAN -->
<div class="modal fade" id="modalTambahPelanggan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-1"></i> Tambah Pelanggan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="mb-3">
                        <label for="no_hp" class="form-label">Nomor HP / WhatsApp *</label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp" placeholder="Contoh: 081234567890" required>
                    </div>
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat domisili"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="status_member" class="form-label">Status Keanggotaan</label>
                        <select class="form-select" id="status_member" name="status_member">
                            <option value="Member">Member (Mendapat Diskon 5%)</option>
                            <option value="Non-Member" selected>Non-Member (Reguler)</option>
                        </select>
                        <small class="text-muted d-block mt-1">ID otomatis: Member (<code>IDM-DDMM-XXX</code>) / Non-Member (<code>CUST-DDMM-XXX</code>)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Pelanggan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PELANGGAN -->
<div class="modal fade" id="modalEditPelanggan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Data Pelanggan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_pelanggan" id="edit_id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small">ID Pelanggan</label>
                        <input type="text" class="form-control bg-light font-monospace fw-bold" id="display_edit_id" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="edit_nama" class="form-label">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="edit_nama" name="nama_pelanggan" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_hp" class="form-label">Nomor HP / WhatsApp *</label>
                        <input type="text" class="form-control" id="edit_hp" name="no_hp" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_alamat" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" id="edit_alamat" name="alamat" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Status Keanggotaan</label>
                        <select class="form-select" id="edit_status" name="status_member">
                            <option value="Member">Member (Diskon 5%)</option>
                            <option value="Non-Member">Non-Member</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = new bootstrap.Modal(document.getElementById('modalEditPelanggan'));
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('display_edit_id').value = this.dataset.id;
            document.getElementById('edit_nama').value = this.dataset.nama;
            document.getElementById('edit_hp').value = this.dataset.hp;
            document.getElementById('edit_alamat').value = this.dataset.alamat;
            document.getElementById('edit_status').value = this.dataset.status;
            editModal.show();
        });
    });
});
</script>

<?php include 'components/footer.php'; ?>
