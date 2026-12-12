<?php
require_once 'koneksi.php';
cekLogin();

$idTransaksi = trim($_GET['id'] ?? '');

if (empty($idTransaksi)) {
    die("ID Transaksi tidak ditemukan.");
}

$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan, p.no_hp, p.alamat, p.status_member, l.nama_layanan, l.harga_per_kg, u.nama AS nama_petugas
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    JOIN layanan l ON t.id_layanan = l.id_layanan
    LEFT JOIN users u ON t.id_user = u.id_user
    WHERE t.id_transaksi = ?
");
$stmt->execute([$idTransaksi]);
$trx = $stmt->fetch();

if (!$trx) {
    die("Data transaksi tidak ditemukan di sistem.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Transaksi - <?= htmlspecialchars($trx['id_transaksi']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Courier New', Courier, monospace;
            padding: 20px;
        }
        .nota-box {
            max-width: 400px;
            margin: auto;
            background: #fff;
            padding: 25px;
            border: 1px dashed #333;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .line {
            border-bottom: 1px dashed #333;
            margin: 12px 0;
        }
        .double-line {
            border-bottom: 2px dashed #000;
            margin: 12px 0;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .nota-box {
                border: none;
                box-shadow: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-primary fw-bold me-2">
        <i class="bi bi-printer me-1"></i> Cetak Nota
    </button>
    <a href="kasir.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Kasir
    </a>
</div>

<div class="nota-box">
    <!-- Header Nota -->
    <div class="text-center">
        <h4 class="fw-bold mb-0">LAUNDRY APP</h4>
        <small>Jl. Bersih Sejahtera No. 88, Kota Anda</small><br>
        <small>Telp/WA: 0812-3456-7890</small>
    </div>

    <div class="double-line"></div>

    <!-- Info Transaksi -->
    <table class="w-100 small">
        <tr>
            <td>No. Nota</td>
            <td class="text-end fw-bold"><?= htmlspecialchars($trx['id_transaksi']) ?></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="text-end"><?= date('d/m/Y H:i', strtotime($trx['tanggal_masuk'])) ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td class="text-end"><?= htmlspecialchars($trx['nama_petugas'] ?: 'Admin') ?></td>
        </tr>
    </table>

    <div class="line"></div>

    <!-- Info Pelanggan -->
    <table class="w-100 small">
        <tr>
            <td>Pelanggan</td>
            <td class="text-end fw-bold"><?= htmlspecialchars($trx['nama_pelanggan']) ?></td>
        </tr>
        <tr>
            <td>ID / Status</td>
            <td class="text-end">
                <?= htmlspecialchars($trx['id_pelanggan']) ?> 
                (<b><?= $trx['status_member'] ?></b>)
            </td>
        </tr>
        <tr>
            <td>No. HP</td>
            <td class="text-end"><?= htmlspecialchars($trx['no_hp']) ?></td>
        </tr>
    </table>

    <div class="line"></div>

    <!-- Rincian Cucian -->
    <div class="small">
        <div class="fw-bold"><?= htmlspecialchars($trx['nama_layanan']) ?></div>
        <div class="d-flex justify-content-between">
            <span><?= $trx['berat_kg'] ?> kg x <?= formatRupiah($trx['harga_per_kg']) ?></span>
            <span><?= formatRupiah($trx['subtotal']) ?></span>
        </div>
        <?php if ((float)$trx['diskon'] > 0): ?>
            <div class="d-flex justify-content-between text-success">
                <span>Diskon Member (5%)</span>
                <span>- <?= formatRupiah($trx['diskon']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="double-line"></div>

    <!-- Total & Status -->
    <table class="w-100 fw-bold">
        <tr>
            <td>TOTAL</td>
            <td class="text-end fs-5 text-primary"><?= formatRupiah($trx['total_harga']) ?></td>
        </tr>
        <tr>
            <td>STATUS BAYAR</td>
            <td class="text-end">
                <?php if ($trx['status_bayar'] === 'Lunas'): ?>
                    <span class="badge bg-success">LUNAS</span>
                <?php else: ?>
                    <span class="badge bg-danger">BELUM LUNAS</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td>STATUS CUCIAN</td>
            <td class="text-end">
                <span class="badge bg-secondary"><?= strtoupper($trx['status_cucian']) ?></span>
            </td>
        </tr>
    </table>

    <?php if (!empty($trx['catatan'])): ?>
        <div class="line"></div>
        <div class="small">
            <b>Catatan:</b> <?= htmlspecialchars($trx['catatan']) ?>
        </div>
    <?php endif; ?>

    <div class="line"></div>

    <!-- Footer Note -->
    <div class="text-center small mt-3" style="font-size: 0.75rem;">
        <p class="mb-1">Terima kasih atas kepercayaan Anda!</p>
        <p class="text-muted mb-0">* Pengambilan cucian wajib membawa nota ini.<br>* Cucian yang tidak diambil dalam 30 hari di luar tanggung jawab kami.</p>
    </div>
</div>

</body>
</html>
