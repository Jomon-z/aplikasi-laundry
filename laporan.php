<?php 
require_once 'koneksi.php';

// Cek autentikasi & otorisasi khusus Owner
cekOwner();

// Mode Laporan: 'range' (rentang tanggal), 'bulanan' (bulan & tahun), 'member' (per member)
$mode = $_GET['mode'] ?? 'range';

$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-m-01'); // Awal bulan ini
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');  // Hari ini
$bulan      = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun      = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$idMember   = trim($_GET['id_member'] ?? '');

$daftarBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Inisialisasi data
$daftarLaporan = [];
$totalOmsetLunas = 0;
$totalPiutang    = 0;
$totalDiskon     = 0;
$totalBerat      = 0;
$totalTrx        = 0;

$judulPeriode = '';

if ($mode === 'range') {
    $judulPeriode = "Periode Tanggal: " . date('d/m/Y', strtotime($tglMulai)) . " s/d " . date('d/m/Y', strtotime($tglSelesai));
    $stmt = $pdo->prepare("
        SELECT t.*, p.nama_pelanggan, p.status_member, l.nama_layanan
        FROM transaksi t
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        JOIN layanan l ON t.id_layanan = l.id_layanan
        WHERE DATE(t.tanggal_masuk) BETWEEN :mulai AND :selesai
        ORDER BY t.tanggal_masuk ASC
    ");
    $stmt->execute(['mulai' => $tglMulai, 'selesai' => $tglSelesai]);
    $daftarLaporan = $stmt->fetchAll();

} elseif ($mode === 'bulanan') {
    $judulPeriode = "Periode Bulan: " . $daftarBulan[$bulan] . " " . $tahun;
    $stmt = $pdo->prepare("
        SELECT t.*, p.nama_pelanggan, p.status_member, l.nama_layanan
        FROM transaksi t
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        JOIN layanan l ON t.id_layanan = l.id_layanan
        WHERE MONTH(t.tanggal_masuk) = :bln AND YEAR(t.tanggal_masuk) = :thn
        ORDER BY t.tanggal_masuk ASC
    ");
    $stmt->execute(['bln' => $bulan, 'thn' => $tahun]);
    $daftarLaporan = $stmt->fetchAll();

} elseif ($mode === 'member') {
    // Mode rekap akumulasi per pelanggan & member
    $sqlMember = "
        SELECT p.id_pelanggan, p.nama_pelanggan, p.no_hp, p.status_member,
               COUNT(t.id_transaksi) AS frekuensi_cuci,
               COALESCE(SUM(t.berat_kg), 0) AS total_berat,
               COALESCE(SUM(t.diskon), 0) AS total_diskon_didapat,
               COALESCE(SUM(CASE WHEN t.status_bayar = 'Lunas' THEN t.total_harga ELSE 0 END), 0) AS total_belanja_lunas,
               COALESCE(SUM(CASE WHEN t.status_bayar = 'Belum Lunas' THEN t.total_harga ELSE 0 END), 0) AS total_tunggakan
        FROM pelanggan p
        LEFT JOIN transaksi t ON p.id_pelanggan = t.id_pelanggan
    ";
    if ($idMember !== '') {
        $sqlMember .= " WHERE p.id_pelanggan = :idm";
    }
    $sqlMember .= " GROUP BY p.id_pelanggan, p.nama_pelanggan, p.no_hp, p.status_member ORDER BY total_belanja_lunas DESC, frekuensi_cuci DESC";
    
    $stmtMember = $pdo->prepare($sqlMember);
    if ($idMember !== '') {
        $stmtMember->execute(['idm' => $idMember]);
    } else {
        $stmtMember->execute();
    }
    $daftarRekapMember = $stmtMember->fetchAll();
    $judulPeriode = "Laporan Loyalitas & Keuangan Per Member / Pelanggan";
}

// Hitung rekap kalkulasi untuk mode range & bulanan
if ($mode !== 'member') {
    foreach ($daftarLaporan as $row) {
        $totalTrx++;
        $totalBerat  += (float)$row['berat_kg'];
        $totalDiskon += (float)$row['diskon'];
        if ($row['status_bayar'] === 'Lunas') {
            $totalOmsetLunas += (float)$row['total_harga'];
        } else {
            $totalPiutang += (float)$row['total_harga'];
        }
    }
}

// Ambil list member untuk dropdown filter
$listMember = $pdo->query("SELECT id_pelanggan, nama_pelanggan, status_member FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();

include 'components/header.php'; 
include 'components/sidebar.php'; 
?>

<!-- Custom Print Styling Khusus Halaman Laporan -->
<style>
    @media print {
        @page {
            size: landscape;
            margin: 6mm 8mm;
        }
        body {
            font-size: 9pt !important;
        }
        .main-content {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .table-responsive {
            overflow: visible !important;
            display: block !important;
            width: 100% !important;
        }
        table {
            width: 100% !important;
            table-layout: auto !important;
            font-size: 8.5pt !important;
            border-collapse: collapse !important;
        }
        table th, table td {
            padding: 3px 5px !important;
            border: 1px solid #222 !important;
            color: #000 !important;
        }
        .tanda-tangan {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            margin-top: 15px !important;
        }
        .spasi-ttd {
            height: 40px !important;
        }
        .card-header-print {
            border: none !important;
            padding: 2px 0 !important;
        }
    }
</style>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Laporan Keuangan & Member</h3>
            <p class="text-muted small mb-0">Analisis pendapatan, piutang, dan keaktifan pelanggan/member.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-primary fw-bold shadow-sm">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>

    <!-- Kop Khusus Saat Dicetak (Hanya Muncul Saat Print) -->
    <div class="d-none d-print-block text-center mb-2 pb-2 border-bottom border-dark">
        <h4 class="fw-bold mb-0">LAUNDRY APP - SISTEM LAPORAN OPERASIONAL & KEUANGAN</h4>
        <small class="text-muted d-block">Jl. Bersih Sejahtera No. 88 | Telp/WA: 0812-3456-7890</small>
        <div class="fw-bold text-dark mt-1" style="font-size: 10.5pt;"><?= htmlspecialchars($judulPeriode) ?></div>
        <small class="text-muted" style="font-size: 8pt;">Dicetak: <?= date('d/m/Y H:i') ?> | Oleh: <?= htmlspecialchars($_SESSION['nama']) ?> (<?= ucfirst($_SESSION['role']) ?>)</small>
    </div>

    <!-- Navigasi Tab Pilihan Laporan (No Print) -->
    <ul class="nav nav-pills mb-4 no-print gap-2 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link <?= ($mode === 'range') ? 'active fw-bold' : 'text-dark' ?>" href="laporan.php?mode=range">
                <i class="bi bi-calendar-range me-1"></i> 1. Rentang Hari (Range Tanggal)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($mode === 'bulanan') ? 'active fw-bold' : 'text-dark' ?>" href="laporan.php?mode=bulanan">
                <i class="bi bi-calendar-month me-1"></i> 2. Bulanan & Tahunan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($mode === 'member') ? 'active fw-bold' : 'text-dark' ?>" href="laporan.php?mode=member">
                <i class="bi bi-people me-1"></i> 3. Laporan Per Member
            </a>
        </li>
    </ul>

    <!-- Form Filter Sesuai Tab Terpilih (No Print) -->
    <div class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-body p-3">
            <?php if ($mode === 'range'): ?>
                <form method="GET" action="laporan.php" class="row g-3 align-items-end">
                    <input type="hidden" name="mode" value="range">
                    <div class="col-md-4">
                        <label class="form-label">Dari Tanggal:</label>
                        <input type="date" class="form-control" name="tgl_mulai" value="<?= htmlspecialchars($tglMulai) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sampai Tanggal:</label>
                        <input type="date" class="form-control" name="tgl_selesai" value="<?= htmlspecialchars($tglSelesai) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                            <i class="bi bi-filter me-1"></i> Tampilkan Laporan Range
                        </button>
                    </div>
                </form>
            <?php elseif ($mode === 'bulanan'): ?>
                <form method="GET" action="laporan.php" class="row g-3 align-items-end">
                    <input type="hidden" name="mode" value="bulanan">
                    <div class="col-md-4">
                        <label class="form-label">Pilih Bulan:</label>
                        <select class="form-select" name="bulan" required>
                            <?php foreach ($daftarBulan as $num => $namaBulan): ?>
                                <option value="<?= $num ?>" <?= ($bulan === $num) ? 'selected' : '' ?>>
                                    <?= $namaBulan ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pilih Tahun:</label>
                        <select class="form-select" name="tahun" required>
                            <?php 
                            $thnSekarang = (int)date('Y');
                            for ($y = $thnSekarang; $y >= $thnSekarang - 4; $y--): ?>
                                <option value="<?= $y ?>" <?= ($tahun === $y) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                            <i class="bi bi-filter me-1"></i> Tampilkan Laporan Bulanan
                        </button>
                    </div>
                </form>
            <?php elseif ($mode === 'member'): ?>
                <form method="GET" action="laporan.php" class="row g-3 align-items-end">
                    <input type="hidden" name="mode" value="member">
                    <div class="col-md-8">
                        <label class="form-label">Filter Spesifik Pelanggan / Member:</label>
                        <select class="form-select" name="id_member">
                            <option value="">-- Semua Pelanggan & Member --</option>
                            <?php foreach ($listMember as $lm): ?>
                                <option value="<?= htmlspecialchars($lm['id_pelanggan']) ?>" <?= ($idMember === $lm['id_pelanggan']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lm['nama_pelanggan']) ?> (<?= htmlspecialchars($lm['id_pelanggan']) ?>) - <?= $lm['status_member'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                            <i class="bi bi-filter me-1"></i> Tampilkan Rekap Member
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($mode !== 'member'): ?>
        <!-- KARTU RINGKASAN KEUANGAN DI LAYAR (No Print agar hemat kertas) -->
        <div class="row g-3 mb-4 no-print">
            <div class="col-md-3">
                <div class="card border-0 bg-success text-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <span class="small text-white-50 d-block mb-1">Total Pemasukan (Lunas)</span>
                        <h4 class="fw-bold mb-0"><?= formatRupiah($totalOmsetLunas) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 bg-danger text-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <span class="small text-white-50 d-block mb-1">Piutang (Belum Lunas)</span>
                        <h4 class="fw-bold mb-0"><?= formatRupiah($totalPiutang) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 bg-info text-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <span class="small text-white-50 d-block mb-1">Diskon Member (5%)</span>
                        <h4 class="fw-bold mb-0"><?= formatRupiah($totalDiskon) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 bg-primary text-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <span class="small text-white-50 d-block mb-1">Total Transaksi & Berat</span>
                        <h5 class="fw-bold mb-0"><?= number_format($totalTrx) ?> Trx (<?= number_format($totalBerat, 1) ?> kg)</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- RINGKASAN RINGKAS SAAT PRINT (Hemat Tempat, 1 Baris) -->
        <div class="d-none d-print-block mb-2 p-2 border border-dark rounded" style="background-color: #f8fafc;">
            <div class="row text-center g-1" style="font-size: 8.5pt;">
                <div class="col-3"><b>Pemasukan (Lunas):</b><br><?= formatRupiah($totalOmsetLunas) ?></div>
                <div class="col-3"><b>Piutang (Belum Lunas):</b><br><?= formatRupiah($totalPiutang) ?></div>
                <div class="col-3"><b>Diskon Diberikan:</b><br><?= formatRupiah($totalDiskon) ?></div>
                <div class="col-3"><b>Total Cucian:</b><br><?= number_format($totalTrx) ?> Trx (<?= number_format($totalBerat, 1) ?> kg)</div>
            </div>
        </div>

        <!-- TABEL RINCIAN TRANSAKSI -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 card-header-print no-print">
                <h6 class="card-title fw-bold mb-0 text-dark"><?= htmlspecialchars($judulPeriode) ?></h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-center align-middle">
                                <th style="width: 35px;">No</th>
                                <th style="width: 130px;">No. Nota</th>
                                <th style="width: 110px;">Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th style="width: 65px;">Berat</th>
                                <th style="width: 90px;">Subtotal</th>
                                <th style="width: 85px;">Diskon (5%)</th>
                                <th style="width: 95px;">Total Bayar</th>
                                <th style="width: 85px;">Status Bayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftarLaporan)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-3 text-muted">
                                        <i class="bi bi-inbox fs-4 d-block mb-1 no-print"></i>
                                        Tidak ada transaksi pada periode yang dipilih.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($daftarLaporan as $row): ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td class="font-monospace fw-bold text-primary"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_masuk'])) ?></td>
                                        <td>
                                            <?= htmlspecialchars($row['nama_pelanggan']) ?>
                                            <?php if ($row['status_member'] === 'Member'): ?>
                                                <span class="badge bg-success" style="font-size: 0.65rem;">Member</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['nama_layanan']) ?></td>
                                        <td class="text-center"><?= $row['berat_kg'] ?> kg</td>
                                        <td><?= formatRupiah($row['subtotal']) ?></td>
                                        <td><?= ((float)$row['diskon'] > 0) ? formatRupiah($row['diskon']) : '-' ?></td>
                                        <td class="fw-bold"><?= formatRupiah($row['total_harga']) ?></td>
                                        <td class="text-center">
                                            <?php if ($row['status_bayar'] === 'Lunas'): ?>
                                                <span class="badge bg-success">Lunas</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Belum Lunas</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($daftarLaporan)): ?>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="5" class="text-end">TOTAL KESELURUHAN:</td>
                                    <td class="text-center"><?= number_format($totalBerat, 1) ?> kg</td>
                                    <td><?= formatRupiah($totalOmsetLunas + $totalPiutang + $totalDiskon) ?></td>
                                    <td class="text-success">- <?= formatRupiah($totalDiskon) ?></td>
                                    <td class="text-primary"><?= formatRupiah($totalOmsetLunas + $totalPiutang) ?></td>
                                    <td class="text-center">
                                        <small class="text-success d-block">Lunas: <?= formatRupiah($totalOmsetLunas) ?></small>
                                        <small class="text-danger d-block">Piutang: <?= formatRupiah($totalPiutang) ?></small>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- TABEL REKAP PER MEMBER / PELANGGAN -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 card-header-print no-print">
                <h6 class="card-title fw-bold mb-0 text-dark"><?= htmlspecialchars($judulPeriode) ?></h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-center align-middle">
                                <th style="width: 35px;">No</th>
                                <th style="width: 120px;">ID Pelanggan</th>
                                <th>Nama Pelanggan</th>
                                <th style="width: 110px;">No. HP</th>
                                <th style="width: 90px;">Status Member</th>
                                <th style="width: 70px;">Frekuensi</th>
                                <th style="width: 80px;">Total Berat</th>
                                <th style="width: 95px;">Diskon Didapat</th>
                                <th style="width: 105px;">Total Lunas</th>
                                <th style="width: 105px;">Tunggakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftarRekapMember)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-3 text-muted">
                                        <i class="bi bi-people fs-4 d-block mb-1 no-print"></i>
                                        Tidak ada data member/pelanggan ditemukan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $no = 1; 
                                $grandTotalBerat = 0;
                                $grandTotalLunas = 0;
                                $grandTotalPiutang = 0;
                                foreach ($daftarRekapMember as $rm): 
                                    $grandTotalBerat   += (float)$rm['total_berat'];
                                    $grandTotalLunas   += (float)$rm['total_belanja_lunas'];
                                    $grandTotalPiutang += (float)$rm['total_tunggakan'];
                                ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td class="font-monospace fw-bold text-primary"><?= htmlspecialchars($rm['id_pelanggan']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($rm['nama_pelanggan']) ?></td>
                                        <td><?= htmlspecialchars($rm['no_hp']) ?></td>
                                        <td class="text-center">
                                            <?php if ($rm['status_member'] === 'Member'): ?>
                                                <span class="badge bg-success" style="font-size: 0.65rem;">Member</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary" style="font-size: 0.65rem;">Non-Member</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-bold"><?= number_format($rm['frekuensi_cuci']) ?>x</td>
                                        <td class="text-center"><?= number_format($rm['total_berat'], 1) ?> kg</td>
                                        <td class="text-success"><?= formatRupiah($rm['total_diskon_didapat']) ?></td>
                                        <td class="fw-bold text-success"><?= formatRupiah($rm['total_belanja_lunas']) ?></td>
                                        <td class="<?= ((float)$rm['total_tunggakan'] > 0) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                            <?= formatRupiah($rm['total_tunggakan']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($daftarRekapMember)): ?>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="6" class="text-end">TOTAL KESELURUHAN:</td>
                                    <td class="text-center"><?= number_format($grandTotalBerat, 1) ?> kg</td>
                                    <td>-</td>
                                    <td class="text-success"><?= formatRupiah($grandTotalLunas) ?></td>
                                    <td class="text-danger"><?= formatRupiah($grandTotalPiutang) ?></td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tanda Tangan Cetak (Hanya Muncul Saat Print, Pas 1 Halaman) -->
    <div class="d-none d-print-block tanda-tangan">
        <div class="row">
            <div class="col-6 text-center">
                <p class="mb-0 fw-semibold">Mengetahui,</p>
                <b class="d-block">Owner Laundry</b>
                <div class="spasi-ttd"></div>
                <p class="fw-bold mb-0">( ............................................ )</p>
            </div>
            <div class="col-6 text-center">
                <p class="mb-0 fw-semibold">Kasir / Petugas Bertugas,</p>
                <b class="d-block">Staf Kasir</b>
                <div class="spasi-ttd"></div>
                <p class="fw-bold mb-0">( <?= htmlspecialchars($_SESSION['nama']) ?> )</p>
            </div>
        </div>
    </div>
</div>

<?php include 'components/footer.php'; ?>
