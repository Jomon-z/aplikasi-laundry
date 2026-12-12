<?php 
require_once 'koneksi.php';
cekOwner();

$pesan = '';
$tipePesan = '';

// Proses Tambah Layanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama  = trim($_POST['nama_layanan'] ?? '');
    $harga = floatval($_POST['harga_per_kg'] ?? 0);

    if ($nama === '' || $harga <= 0) {
        $pesan = 'Nama Layanan dan Tarif Harga harus valid!';
        $tipePesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO layanan (nama_layanan, harga_per_kg) VALUES (?, ?)");
            $stmt->execute([$nama, $harga]);
            $pesan = "Layanan <b>{$nama}</b> berhasil ditambahkan!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal menyimpan: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Edit Layanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id    = intval($_POST['id_layanan'] ?? 0);
    $nama  = trim($_POST['nama_layanan'] ?? '');
    $harga = floatval($_POST['harga_per_kg'] ?? 0);

    if ($id <= 0 || $nama === '' || $harga <= 0) {
        $pesan = 'Semua field wajib diisi dengan benar!';
        $tipePesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE layanan SET nama_layanan = ?, harga_per_kg = ? WHERE id_layanan = ?");
            $stmt->execute([$nama, $harga, $id]);
            $pesan = "Data layanan berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal update: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Hapus Layanan
if (isset($_GET['hapus'])) {
    $idHapus = intval($_GET['hapus']);
    // Cek apakah ada di transaksi
    $cek = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE id_layanan = ?");
    $cek->execute([$idHapus]);
    if ($cek->fetchColumn() > 0) {
        $pesan = "Layanan tidak dapat dihapus karena sudah digunakan dalam data transaksi!";
        $tipePesan = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM layanan WHERE id_layanan = ?");
            $stmt->execute([$idHapus]);
            $pesan = "Layanan berhasil dihapus!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal menghapus: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Ambil semua layanan dari database
$dataLayanan = $pdo->query("SELECT * FROM layanan ORDER BY id_layanan ASC")->fetchAll();

include 'components/header.php'; 
include 'components/sidebar.php'; 
?>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Data Layanan Laundry</h3>
            <p class="text-muted small mb-0">Kelola daftar layanan dan tarif harga paket cucian per kilogram.</p>
        </div>
        <button type="button" class="btn btn-primary fw-bold px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahLayanan">
            <i class="bi bi-plus-circle me-1"></i> + Tambah Layanan
        </button>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= $pesan ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- TABEL DATA LAYANAN -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-tags-fill text-primary fs-5"></i>
                <h6 class="fw-bold mb-0 text-dark">Daftar Paket Layanan</h6>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size: 0.78rem;">
                    <?= count($dataLayanan) ?> Layanan
                </span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 80px;">No</th>
                            <th>Nama Paket Layanan</th>
                            <th style="width: 250px;">Tarif Harga / Kg</th>
                            <th class="text-end pe-4" style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataLayanan)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-tags fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <span class="fw-semibold">Belum ada data paket layanan laundry.</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($dataLayanan as $row): ?>
                                <tr>
                                    <td class="ps-4 text-muted fw-bold"><?= $no++ ?></td>
                                    <td class="fw-bold text-dark">
                                        <?= htmlspecialchars($row['nama_layanan']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill fw-bold fs-6">
                                            <?= formatRupiah($row['harga_per_kg']) ?> <span class="fw-normal small">/ kg</span>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary btn-edit-layanan fw-semibold"
                                                    data-id="<?= $row['id_layanan'] ?>"
                                                    data-nama="<?= htmlspecialchars($row['nama_layanan']) ?>"
                                                    data-harga="<?= $row['harga_per_kg'] ?>"
                                                    title="Edit Layanan">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </button>
                                            <a href="layanan.php?hapus=<?= $row['id_layanan'] ?>" 
                                               class="btn btn-outline-danger fw-semibold"
                                               data-confirm-delete="<?= htmlspecialchars($row['nama_layanan'], ENT_QUOTES, 'UTF-8') ?>"
                                               title="Hapus Layanan">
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

<!-- MODAL TAMBAH LAYANAN -->
<div class="modal fade" id="modalTambahLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-1"></i> Tambah Layanan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="nama_layanan" class="form-label">Nama Layanan *</label>
                        <input type="text" class="form-control" id="nama_layanan" name="nama_layanan" placeholder="Contoh: Cuci Karpet / Cuci Sepatu" required>
                    </div>
                    <div class="mb-3">
                        <label for="harga_per_kg" class="form-label">Tarif per Kg (Rp) *</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" step="500" class="form-control" id="harga_per_kg" name="harga_per_kg" placeholder="Contoh: 8000" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Layanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT LAYANAN -->
<div class="modal fade" id="modalEditLayanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Paket Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_layanan" id="edit_id_layanan">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_nama_layanan" class="form-label">Nama Layanan *</label>
                        <input type="text" class="form-control" id="edit_nama_layanan" name="nama_layanan" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_harga_layanan" class="form-label">Tarif per Kg (Rp) *</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" step="500" class="form-control" id="edit_harga_layanan" name="harga_per_kg" required>
                        </div>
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
    const editModal = new bootstrap.Modal(document.getElementById('modalEditLayanan'));
    document.querySelectorAll('.btn-edit-layanan').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_id_layanan').value = this.dataset.id;
            document.getElementById('edit_nama_layanan').value = this.dataset.nama;
            document.getElementById('edit_harga_layanan').value = this.dataset.harga;
            editModal.show();
        });
    });
});
</script>

<?php include 'components/footer.php'; ?>
