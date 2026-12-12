<?php 
require_once 'koneksi.php';

$pesan = '';
$tipePesan = '';

// Proses Update Status Cucian / Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'update_status') {
    $idTrx        = trim($_POST['id_transaksi'] ?? '');
    $statusCucian = $_POST['status_cucian'] ?? 'Baru';
    $statusBayar  = $_POST['status_bayar'] ?? 'Belum Lunas';

    if (!empty($idTrx)) {
        try {
            $stmt = $pdo->prepare("UPDATE transaksi SET status_cucian = ?, status_bayar = ? WHERE id_transaksi = ?");
            $stmt->execute([$statusCucian, $statusBayar, $idTrx]);
            $pesan = "Status transaksi <b>{$idTrx}</b> berhasil diperbarui!";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = "Gagal memperbarui status: " . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Hapus Transaksi
if (isset($_GET['hapus'])) {
    $idHapus = trim($_GET['hapus']);
    try {
        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->execute([$idHapus]);
        $pesan = "Transaksi <b>{$idHapus}</b> berhasil dihapus.";
        $tipePesan = 'success';
    } catch (PDOException $e) {
        $pesan = "Gagal menghapus transaksi: " . $e->getMessage();
        $tipePesan = 'danger';
    }
}

// Filter Parameter
$filterTanggal = $_GET['tanggal'] ?? '';
$filterStatus  = $_GET['status_cucian'] ?? '';
$filterBayar   = $_GET['status_bayar'] ?? '';
$filterCari    = trim($_GET['cari'] ?? '');

$sql = "
    SELECT t.*, p.nama_pelanggan, p.status_member, p.no_hp, l.nama_layanan, l.harga_per_kg, u.nama AS nama_petugas
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN layanan l ON t.id_layanan = l.id_layanan
    LEFT JOIN users u ON t.id_user = u.id_user
    WHERE 1=1
";
$params = [];

if ($filterTanggal !== '') {
    $sql .= " AND DATE(t.tanggal_masuk) = :tgl";
    $params['tgl'] = $filterTanggal;
}

if ($filterStatus !== '') {
    $sql .= " AND t.status_cucian = :sc";
    $params['sc'] = $filterStatus;
}

if ($filterBayar !== '') {
    $sql .= " AND t.status_bayar = :sb";
    $params['sb'] = $filterBayar;
}

if ($filterCari !== '') {
    $sql .= " AND (t.id_transaksi LIKE :cari1 OR p.nama_pelanggan LIKE :cari2 OR p.id_pelanggan LIKE :cari3)";
    $keyword = "%{$filterCari}%";
    $params['cari1'] = $keyword;
    $params['cari2'] = $keyword;
    $params['cari3'] = $keyword;
}

$sql .= " ORDER BY t.tanggal_masuk DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarTransaksi = $stmt->fetchAll();

include 'components/header.php'; 
include 'components/sidebar.php'; 
?>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1">Riwayat Transaksi</h3>
            <p class="text-muted small mb-0">Daftar seluruh transaksi cucian dan pembaruan status.</p>
        </div>
        <div>
            <a href="kasir.php" class="btn btn-primary fw-semibold">
                <i class="bi bi-cart-plus me-1"></i> Transaksi Kasir Baru
            </a>
        </div>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= $pesan ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="riwayat.php" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Cari No. Nota / Nama</label>
                    <input type="text" name="cari" class="form-control form-control-sm" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($filterCari) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tanggal Masuk</label>
                    <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($filterTanggal) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status Cucian</label>
                    <select name="status_cucian" class="form-select form-select-sm">
                        <option value="">Semua Status Cucian</option>
                        <option value="Baru" <?= ($filterStatus === 'Baru') ? 'selected' : '' ?>>Baru</option>
                        <option value="Proses" <?= ($filterStatus === 'Proses') ? 'selected' : '' ?>>Proses</option>
                        <option value="Selesai" <?= ($filterStatus === 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                        <option value="Diambil" <?= ($filterStatus === 'Diambil') ? 'selected' : '' ?>>Diambil</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status Bayar</label>
                    <select name="status_bayar" class="form-select form-select-sm">
                        <option value="">Semua Bayar</option>
                        <option value="Lunas" <?= ($filterBayar === 'Lunas') ? 'selected' : '' ?>>Lunas</option>
                        <option value="Belum Lunas" <?= ($filterBayar === 'Belum Lunas') ? 'selected' : '' ?>>Belum Lunas</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-secondary btn-sm flex-grow-1">Filter</button>
                    <a href="riwayat.php" class="btn btn-outline-secondary btn-sm" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL RIWAYAT TRANSAKSI -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-primary fs-5"></i>
                <h6 class="fw-bold mb-0 text-dark">Daftar Riwayat Transaksi</h6>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size: 0.78rem;">
                    <?= count($daftarTransaksi) ?> Transaksi
                </span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 170px;">No. Nota</th>
                            <th style="width: 140px;">Tanggal Masuk</th>
                            <th>Pelanggan</th>
                            <th>Layanan & Berat</th>
                            <th style="width: 140px;">Total Bayar</th>
                            <th style="width: 120px;">Status Cucian</th>
                            <th style="width: 120px;">Status Bayar</th>
                            <th class="text-end pe-4" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarTransaksi)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-2 d-block mb-2"></i>
                                    Tidak ada data transaksi yang ditemukan.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarTransaksi as $t): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary font-monospace"><?= htmlspecialchars($t['id_transaksi']) ?></td>
                                    <td>
                                        <div><?= date('d/m/Y', strtotime($t['tanggal_masuk'])) ?></div>
                                        <small class="text-muted"><?= date('H:i', strtotime($t['tanggal_masuk'])) ?> WIB</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($t['nama_pelanggan']) ?></div>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($t['id_pelanggan']) ?>
                                            <?php if ($t['status_member'] === 'Member'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Member</span>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($t['nama_layanan']) ?></div>
                                        <span class="badge bg-light text-dark border"><?= $t['berat_kg'] ?> kg</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= formatRupiah($t['total_harga']) ?></div>
                                        <?php if ((float)$t['diskon'] > 0): ?>
                                            <small class="text-success"><i class="bi bi-tag-fill me-1"></i>Hemat <?= formatRupiah($t['diskon']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $sc = $t['status_cucian'];
                                        $badgeCucian = 'bg-secondary';
                                        if ($sc === 'Baru') $badgeCucian = 'bg-primary';
                                        elseif ($sc === 'Proses') $badgeCucian = 'bg-warning text-dark';
                                        elseif ($sc === 'Selesai') $badgeCucian = 'bg-success';
                                        elseif ($sc === 'Diambil') $badgeCucian = 'bg-dark';
                                        ?>
                                        <span class="badge <?= $badgeCucian ?>"><?= $sc ?></span>
                                    </td>
                                    <td>
                                        <?php if ($t['status_bayar'] === 'Lunas'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Belum Lunas</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <a href="cetak_nota.php?id=<?= urlencode($t['id_transaksi']) ?>" target="_blank" class="btn btn-outline-info" title="Cetak Nota">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-warning" 
                                                    onclick='bukaModalStatus(<?= json_encode($t) ?>)' 
                                                    title="Ubah Status">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <a href="riwayat.php?hapus=<?= urlencode($t['id_transaksi']) ?>" 
                                               class="btn btn-outline-danger" 
                                               data-confirm-delete="<?= htmlspecialchars($t['id_transaksi'], ENT_QUOTES, 'UTF-8') ?>"
                                               title="Hapus">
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

<!-- MODAL EDIT STATUS TRANSAKSI -->
<div class="modal fade" id="modalEditStatus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-1"></i> Update Status Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="riwayat.php" method="POST">
                <input type="hidden" name="aksi" value="update_status">
                <input type="hidden" name="id_transaksi" id="modal_id_transaksi">

                <div class="modal-body">
                    <div class="alert alert-light border mb-3">
                        <div class="small text-muted">No. Nota:</div>
                        <div class="h5 fw-bold text-primary font-monospace mb-1" id="modal_display_nota">-</div>
                        <div class="small text-muted" id="modal_display_pelanggan">-</div>
                    </div>

                    <div class="mb-3">
                        <label for="modal_status_cucian" class="form-label fw-bold">Status Proses Cucian</label>
                        <select name="status_cucian" id="modal_status_cucian" class="form-select form-select-lg">
                            <option value="Baru">Baru (Cucian Diterima)</option>
                            <option value="Proses">Proses (Sedang Dicuci/Setrika)</option>
                            <option value="Selesai">Selesai (Siap Diambil)</option>
                            <option value="Diambil">Diambil (Sudah Diterima Pelanggan)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="modal_status_bayar" class="form-label fw-bold">Status Pembayaran</label>
                        <select name="status_bayar" id="modal_status_bayar" class="form-select form-select-lg">
                            <option value="Belum Lunas">Belum Lunas</option>
                            <option value="Lunas">Lunas</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bukaModalStatus(data) {
    document.getElementById('modal_id_transaksi').value = data.id_transaksi;
    document.getElementById('modal_display_nota').innerText = data.id_transaksi;
    document.getElementById('modal_display_pelanggan').innerText = data.nama_pelanggan + ' (' + data.id_pelanggan + ')';
    document.getElementById('modal_status_cucian').value = data.status_cucian;
    document.getElementById('modal_status_bayar').value = data.status_bayar;

    const modal = new bootstrap.Modal(document.getElementById('modalEditStatus'));
    modal.show();
}
</script>

<?php include 'components/footer.php'; ?>
