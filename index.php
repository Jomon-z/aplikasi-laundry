<?php 
require_once 'koneksi.php';
include 'components/header.php'; 
include 'components/sidebar.php'; 

// 1. Statistik
// Transaksi Hari Ini
$stmtHariIni = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal_masuk) = CURDATE()");
$transaksiHariIni = $stmtHariIni->fetchColumn() ?: 0;

// Cucian Diproses
$stmtProses = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status_cucian = 'Proses'");
$cucianProses = $stmtProses->fetchColumn() ?: 0;

// Cucian Selesai
$stmtSelesai = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status_cucian = 'Selesai'");
$cucianSelesai = $stmtSelesai->fetchColumn() ?: 0;

// Cucian Diambil
$stmtDiambil = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status_cucian = 'Diambil'");
$cucianDiambil = $stmtDiambil->fetchColumn() ?: 0;

// 2. Transaksi Terbaru (5 data terakhir)
$stmtTerbaru = $pdo->query("
    SELECT t.*, p.nama_pelanggan, p.status_member, l.nama_layanan 
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN layanan l ON t.id_layanan = l.id_layanan
    ORDER BY t.tanggal_masuk DESC 
    LIMIT 5
");
$transaksiTerbaru = $stmtTerbaru->fetchAll();
?>

<!-- Konten utama -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Dashboard Utama</h3>
            <p class="text-muted small mb-0">Ringkasan aktivitas operasional laundry hari ini.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="kasir.php" class="btn btn-primary fw-semibold">
                <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
            </a>
            <?php if ($_SESSION['role'] === 'owner'): ?>
                <a href="laporan.php" class="btn btn-outline-success fw-semibold">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kartu ringkasan statistik -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 bg-primary text-white shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="card-title mb-0 small text-white-50">Transaksi Hari Ini</span>
                        <i class="bi bi-receipt fs-4 text-white-50"></i>
                    </div>
                    <h2 class="fw-bold mb-0"><?= number_format($transaksiHariIni) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 bg-warning text-dark shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="card-title mb-0 small text-dark-50">Cucian Diproses</span>
                        <i class="bi bi-hourglass-split fs-4 text-dark-50"></i>
                    </div>
                    <h2 class="fw-bold mb-0"><?= number_format($cucianProses) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 bg-success text-white shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="card-title mb-0 small text-white-50">Cucian Selesai</span>
                        <i class="bi bi-check2-circle fs-4 text-white-50"></i>
                    </div>
                    <h2 class="fw-bold mb-0"><?= number_format($cucianSelesai) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 bg-info text-white shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="card-title mb-0 small text-white-50">Cucian Diambil</span>
                        <i class="bi bi-bag-check-fill fs-4 text-white-50"></i>
                    </div>
                    <h2 class="fw-bold mb-0"><?= number_format($cucianDiambil) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL TRANSAKSI TERBARU -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-receipt-cutoff text-primary fs-5"></i>
                <h6 class="card-title mb-0 fw-bold text-dark">
                    <?= count($transaksiTerbaru) ?> Transaksi Terbaru
                </h6>
            </div>
            <a href="riwayat.php" class="btn btn-sm btn-outline-primary fw-semibold">
                Lihat Semua Riwayat <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4">No. Nota</th>
                            <th>Tanggal Masuk</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Total Harga</th>
                            <th>Status Cucian</th>
                            <th class="pe-4">Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerbaru)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                    Belum ada transaksi. Silakan buat transaksi baru di menu <a href="kasir.php">Kasir</a>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerbaru as $trx): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary font-monospace"><?= htmlspecialchars($trx['id_transaksi']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($trx['tanggal_masuk'])) ?></td>
                                    <td>
                                        <?= htmlspecialchars($trx['nama_pelanggan']) ?>
                                        <?php if ($trx['status_member'] === 'Member'): ?>
                                            <span class="badge bg-success ms-1">Member</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary ms-1">Non-Member</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($trx['nama_layanan']) ?> (<?= $trx['berat_kg'] ?> kg)</td>
                                    <td class="fw-bold"><?= formatRupiah($trx['total_harga']) ?></td>
                                    <td>
                                        <?php 
                                        $sc = $trx['status_cucian'];
                                        $badgeCucian = 'bg-secondary';
                                        if ($sc === 'Baru') $badgeCucian = 'bg-primary';
                                        elseif ($sc === 'Proses') $badgeCucian = 'bg-warning text-dark';
                                        elseif ($sc === 'Selesai') $badgeCucian = 'bg-success';
                                        elseif ($sc === 'Diambil') $badgeCucian = 'bg-dark';
                                        ?>
                                        <span class="badge <?= $badgeCucian ?>"><?= $sc ?></span>
                                    </td>
                                    <td>
                                        <?php if ($trx['status_bayar'] === 'Lunas'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Belum Lunas</span>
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

<?php include 'components/footer.php'; ?>
