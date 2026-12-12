<?php 
require_once 'koneksi.php';

$pesan = '';
$tipePesan = '';
$lastTrxId = $_GET['sukses_id'] ?? '';

// Proses Simpan Member Cepat dari Kasir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah_member_cepat') {
    $nama   = trim($_POST['nama_baru'] ?? '');
    $hp     = trim($_POST['hp_baru'] ?? '');
    $alamat = trim($_POST['alamat_baru'] ?? '');
    $status = $_POST['status_baru'] ?? 'Member';

    if ($nama === '' || $hp === '') {
        $pesan = 'Nama dan Nomor HP member wajib diisi!';
        $tipePesan = 'danger';
    } else {
        $idBaru = generateIdPelanggan($pdo, $status);
        try {
            $stmt = $pdo->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, status_member) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$idBaru, $nama, $hp, $alamat, $status]);
            $pesan = "Member baru berhasil didaftarkan: <b>{$idBaru} - {$nama}</b>";
            $tipePesan = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal menyimpan member: ' . $e->getMessage();
            $tipePesan = 'danger';
        }
    }
}

// Proses Transaksi Kasir Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'simpan_transaksi') {
    $tipePelanggan = $_POST['tipe_pelanggan'] ?? 'terdaftar';
    $idPelanggan   = trim($_POST['id_pelanggan'] ?? '');
    $namaNonMember = trim($_POST['nama_non_member'] ?? '');
    $hpNonMember   = trim($_POST['hp_non_member'] ?? '');
    $alamatNonMem  = trim($_POST['alamat_non_member'] ?? '');
    $idLayanan     = intval($_POST['id_layanan'] ?? 0);
    $berat         = floatval($_POST['berat'] ?? 0);
    $statusBayar   = $_POST['status_bayar'] ?? 'Lunas';
    $catatan       = trim($_POST['catatan'] ?? '');
    $userId        = $_SESSION['user_id'] ?? null;

    if ($idLayanan <= 0 || $berat <= 0) {
        $pesan = 'Harap pilih layanan dan masukkan berat cucian dengan benar!';
        $tipePesan = 'danger';
    } elseif ($tipePelanggan === 'non_member' && ($namaNonMember === '' || $hpNonMember === '')) {
        $pesan = 'Nama dan Nomor HP pelanggan non-member wajib diisi!';
        $tipePesan = 'danger';
    } elseif ($tipePelanggan !== 'non_member' && $idPelanggan === '') {
        $pesan = 'Harap pilih pelanggan / member terlebih dahulu!';
        $tipePesan = 'danger';
    } else {
        // Ambil data layanan untuk harga per kg
        $stmtLayanan = $pdo->prepare("SELECT * FROM layanan WHERE id_layanan = ?");
        $stmtLayanan->execute([$idLayanan]);
        $layanan = $stmtLayanan->fetch();

        $pelanggan = null;
        if ($tipePelanggan !== 'non_member') {
            $stmtPelanggan = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
            $stmtPelanggan->execute([$idPelanggan]);
            $pelanggan = $stmtPelanggan->fetch();
        }

        if (!$layanan || ($tipePelanggan !== 'non_member' && !$pelanggan)) {
            $pesan = 'Data pelanggan atau layanan tidak valid!';
            $tipePesan = 'danger';
        } else {
            try {
                $pdo->beginTransaction();

                if ($tipePelanggan === 'non_member') {
                    $idPelanggan = generateIdPelanggan($pdo, 'Non-Member');
                    $stmtNewPelanggan = $pdo->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, status_member) VALUES (?, ?, ?, ?, 'Non-Member')");
                    $stmtNewPelanggan->execute([$idPelanggan, $namaNonMember, $hpNonMember, $alamatNonMem]);
                    $isMember = false;
                } else {
                    $isMember = ($pelanggan['status_member'] === 'Member');
                }

                $hargaKg  = floatval($layanan['harga_per_kg']);
                $subtotal = $hargaKg * $berat;

                // Diskon 5% untuk Member
                $diskon = $isMember ? ($subtotal * 0.05) : 0;
                $totalHarga = $subtotal - $diskon;

                $idTransaksi = generateIdTransaksi($pdo);

                $stmtInsert = $pdo->prepare("
                    INSERT INTO transaksi 
                    (id_transaksi, id_pelanggan, id_layanan, id_user, tanggal_masuk, berat_kg, subtotal, diskon, total_harga, status_cucian, status_bayar, catatan)
                    VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, 'Baru', ?, ?)
                ");
                $stmtInsert->execute([
                    $idTransaksi,
                    $idPelanggan,
                    $idLayanan,
                    $userId,
                    $berat,
                    $subtotal,
                    $diskon,
                    $totalHarga,
                    $statusBayar,
                    $catatan
                ]);

                $pdo->commit();
                header("Location: kasir.php?sukses_id=" . urlencode($idTransaksi));
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesan = 'Gagal menyimpan transaksi: ' . $e->getMessage();
                $tipePesan = 'danger';
            }
        }
    }
}

// Data Layanan & Pelanggan untuk form
$daftarLayanan = $pdo->query("SELECT * FROM layanan ORDER BY id_layanan ASC")->fetchAll();
$daftarPelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();

include 'components/header.php'; 
include 'components/sidebar.php'; 
?>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1">Transaksi Kasir Baru</h3>
            <p class="text-muted small mb-0">Input penerimaan cucian pelanggan dan cetak nota.</p>
        </div>
        <div>
            <button type="button" class="btn btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahMember">
                <i class="bi bi-person-plus-fill me-1"></i> + Tambah Member Baru
            </button>
        </div>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= $pesan ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($lastTrxId): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert">
            <div>
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                Transaksi <b><?= htmlspecialchars($lastTrxId) ?></b> berhasil disimpan!
            </div>
            <div>
                <a href="cetak_nota.php?id=<?= urlencode($lastTrxId) ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Nota Struk
                </a>
                <button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="kasir.php" id="formKasir">
        <input type="hidden" name="aksi" value="simpan_transaksi">
        <div class="row g-4">
            <!-- KOLOM KIRI -->
            <div class="col-lg-7">
                
                <!-- SEGMEN 1: DATA PELANGGAN -->
                <div class="card mb-4 shadow-sm border-0">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                        <h5 class="card-title mb-0 fw-bold"><i class="bi bi-person-badge me-2"></i>Data Pelanggan</h5>
                        <span class="badge bg-light text-primary">Langkah 1</span>
                    </div>
                    <div class="card-body p-4">
                        <!-- Pilihan Tipe Pelanggan -->
                        <div class="btn-group w-100 mb-3" role="group" aria-label="Tipe Pelanggan">
                            <input type="radio" class="btn-check" name="tipe_pelanggan" id="tipe_terdaftar" value="terdaftar" checked>
                            <label class="btn btn-outline-primary fw-semibold" for="tipe_terdaftar">
                                <i class="bi bi-star-fill me-1"></i> Member
                            </label>

                            <input type="radio" class="btn-check" name="tipe_pelanggan" id="tipe_non_member" value="non_member">
                            <label class="btn btn-outline-secondary fw-semibold" for="tipe_non_member">
                                <i class="bi bi-person-fill me-1"></i> Non-Member
                            </label>
                        </div>

                        <div class="customer-mode-panels mb-3">
                            <!-- Mode 1: Pelanggan Terdaftar / Member -->
                            <div id="sectionTerdaftar" class="customer-mode-panel">
                                <div class="mb-3">
                                    <label for="select_pelanggan" class="form-label fw-semibold">Pilih Pelanggan / Member *</label>
                                    <select class="form-select form-select-lg" id="select_pelanggan" name="id_pelanggan" required>
                                        <option value="">-- Cari / Pilih Pelanggan --</option>
                                        <?php foreach ($daftarPelanggan as $p): ?>
                                            <option value="<?= htmlspecialchars($p['id_pelanggan']) ?>"
                                                    data-nama="<?= htmlspecialchars($p['nama_pelanggan']) ?>"
                                                    data-status="<?= htmlspecialchars($p['status_member']) ?>"
                                                    data-hp="<?= htmlspecialchars($p['no_hp']) ?>">
                                                <?= htmlspecialchars($p['nama_pelanggan']) ?> (<?= $p['id_pelanggan'] ?>) - <?= $p['status_member'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Pilih pelanggan terdaftar / member, atau pilih tab <b>Non-Member</b> di atas untuk input cepat.</small>
                                </div>

                                <!-- Info Pelanggan Terpilih (tingginya tetap saat mode form berubah) -->
                                <div id="infoPelanggan" class="p-3 bg-light rounded border">
                                    <div class="row align-items-center">
                                        <div class="col-sm-7">
                                            <div class="text-muted small">Nama Pelanggan:</div>
                                            <h6 class="fw-bold mb-0" id="displayNama">-</h6>
                                            <div class="text-muted small" id="displayHp">Belum ada pelanggan dipilih</div>
                                        </div>
                                        <div class="col-sm-5 text-sm-end mt-2 mt-sm-0">
                                            <div class="text-muted small">Status Member:</div>
                                            <span id="displayStatus" class="badge bg-secondary">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Mode 2: Non-Member (Input Langsung) -->
                            <div id="sectionNonMember" class="customer-mode-panel is-inactive" aria-hidden="true" inert>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nama_non_member" class="form-label fw-semibold">Nama Pelanggan *</label>
                                        <input type="text" class="form-control" id="nama_non_member" name="nama_non_member" placeholder="Contoh: Budi Santoso">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="hp_non_member" class="form-label fw-semibold">Nomor HP / WhatsApp *</label>
                                        <input type="text" class="form-control" id="hp_non_member" name="hp_non_member" placeholder="Contoh: 081234567890">
                                    </div>
                                    <div class="col-12">
                                        <label for="alamat_non_member" class="form-label fw-semibold">Alamat</label>
                                        <textarea class="form-control" id="alamat_non_member" name="alamat_non_member" rows="2" placeholder="Masukkan alamat pelanggan (opsional)"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SEGMEN 2: DETAIL LAYANAN & CUCIAN -->
                <div class="card mb-4 shadow-sm border-0">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
                        <h5 class="card-title mb-0 fw-bold"><i class="bi bi-basket2 me-2"></i>Detail Layanan & Cucian</h5>
                        <span class="badge bg-light text-success">Langkah 2</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="layanan" class="form-label fw-semibold">Pilih Paket Layanan *</label>
                                <select class="form-select" id="layanan" name="id_layanan" required>
                                    <option value="" data-harga="0">-- Pilih Jenis Layanan --</option>
                                    <?php foreach ($daftarLayanan as $lay): ?>
                                        <option value="<?= $lay['id_layanan'] ?>" data-harga="<?= $lay['harga_per_kg'] ?>">
                                            <?= htmlspecialchars($lay['nama_layanan']) ?> (<?= formatRupiah($lay['harga_per_kg']) ?> / kg)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label for="berat" class="form-label fw-semibold">Berat Cucian (Kg) *</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" min="0.1" class="form-control" id="berat" name="berat" placeholder="Contoh: 3.5" required>
                                    <span class="input-group-text">Kg</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="catatan" class="form-label fw-semibold">Catatan Khusus (Opsional)</label>
                                <input type="text" class="form-control" id="catatan" name="catatan" placeholder="Contoh: Baju putih dipisah / parfum lavender">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- KOLOM KANAN / RINGKASAN BIAYA -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 border-top border-4 border-success">
                    <div class="card-body p-4">
                        <h5 class="card-title fw-bold mb-4 text-dark"><i class="bi bi-wallet2 me-2"></i>Ringkasan Biaya</h5>

                        <!-- Rincian Biaya -->
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">Harga per Kg:</span>
                            <span class="fw-semibold" id="harga_kg_label">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">Subtotal:</span>
                            <span class="fw-semibold" id="subtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 text-success">
                            <span>Diskon Member (5%):</span>
                            <span class="fw-bold" id="diskon">- Rp 0</span>
                        </div>

                        <hr class="my-3">

                        <!-- Total Bayar -->
                        <div class="p-3 bg-light rounded text-center mb-4">
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">TOTAL PEMBAYARAN</span>
                            <h2 class="fw-bold text-primary mb-0" id="total_bayar">Rp 0</h2>
                        </div>

                        <!-- Status Pembayaran -->
                        <div class="mb-4">
                            <label class="form-label fw-bold d-block">Status Pembayaran</label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status_bayar" id="lunas" value="Lunas" checked>
                                    <label class="form-check-label fw-bold text-success" for="lunas">
                                        <i class="bi bi-check-circle-fill me-1"></i> Lunas
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status_bayar" id="belum_lunas" value="Belum Lunas">
                                    <label class="form-check-label fw-bold text-danger" for="belum_lunas">
                                        <i class="bi bi-clock-history me-1"></i> Belum Lunas
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg fw-bold py-3 text-uppercase shadow-sm">
                                <i class="bi bi-printer-fill me-1"></i> SIMPAN & PROSES
                            </button>
                            <a href="kasir.php" class="btn btn-outline-secondary">Reset Form</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- MODAL TAMBAH MEMBER CEPAT -->
<div class="modal fade" id="modalTambahMember" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Tambah Member Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="kasir.php">
                <input type="hidden" name="aksi" value="tambah_member_cepat">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="status_baru" class="form-label fw-semibold">Status Keanggotaan</label>
                        <select class="form-select" id="status_baru" name="status_baru">
                            <option value="Member" selected>Member (Diskon 5%)</option>
                            <option value="Non-Member">Non-Member</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="nama_baru" class="form-label fw-semibold">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="nama_baru" name="nama_baru" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="mb-3">
                        <label for="hp_baru" class="form-label fw-semibold">Nomor WhatsApp / HP *</label>
                        <input type="text" class="form-control" id="hp_baru" name="hp_baru" placeholder="Contoh: 081234567890" required>
                    </div>
                    <div class="mb-3">
                        <label for="alamat_baru" class="form-label fw-semibold">Alamat</label>
                        <textarea class="form-control" id="alamat_baru" name="alamat_baru" rows="2" placeholder="Masukkan alamat pelanggan"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Daftarkan Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pelangganSelect = document.getElementById('select_pelanggan');
    const layananSelect   = document.getElementById('layanan');
    const beratInput      = document.getElementById('berat');

    const infoBox       = document.getElementById('infoPelanggan');
    const displayNama   = document.getElementById('displayNama');
    const displayHp     = document.getElementById('displayHp');
    const displayStatus = document.getElementById('displayStatus');

    const hargaKgLabel = document.getElementById('harga_kg_label');
    const subtotalEl   = document.getElementById('subtotal');
    const diskonEl     = document.getElementById('diskon');
    const totalBayarEl = document.getElementById('total_bayar');

    const tipeTerdaftarRadio  = document.getElementById('tipe_terdaftar');
    const tipeNonMemberRadio  = document.getElementById('tipe_non_member');
    const sectionTerdaftar    = document.getElementById('sectionTerdaftar');
    const sectionNonMember    = document.getElementById('sectionNonMember');
    const namaNonMemberInput  = document.getElementById('nama_non_member');
    const hpNonMemberInput    = document.getElementById('hp_non_member');

    let currentIsMember = false;

    function updateStatusMemberFromSelect() {
        const selected = pelangganSelect.options[pelangganSelect.selectedIndex];
        if (pelangganSelect.value) {
            displayNama.innerText = selected.dataset.nama || '-';
            displayHp.innerText = selected.dataset.hp ? 'No. HP: ' + selected.dataset.hp : '-';
            
            const status = selected.dataset.status || 'Non-Member';
            if (status === 'Member') {
                currentIsMember = true;
                displayStatus.className = 'badge bg-success';
                displayStatus.innerHTML = '<i class="bi bi-star-fill me-1"></i>Member (Diskon 5%)';
            } else {
                currentIsMember = false;
                displayStatus.className = 'badge bg-secondary';
                displayStatus.innerText = 'Non-Member';
            }
        } else {
            displayNama.innerText = '-';
            displayHp.innerText = 'Belum ada pelanggan dipilih';
            displayStatus.className = 'badge bg-secondary';
            displayStatus.innerText = '-';
            currentIsMember = false;
        }
    }

    function toggleTipePelanggan() {
        const isTerdaftar = tipeTerdaftarRadio.checked;
        sectionTerdaftar.classList.toggle('is-inactive', !isTerdaftar);
        sectionNonMember.classList.toggle('is-inactive', isTerdaftar);
        sectionTerdaftar.inert = !isTerdaftar;
        sectionNonMember.inert = isTerdaftar;
        sectionTerdaftar.setAttribute('aria-hidden', String(!isTerdaftar));
        sectionNonMember.setAttribute('aria-hidden', String(isTerdaftar));

        pelangganSelect.required = isTerdaftar;
        namaNonMemberInput.required = !isTerdaftar;
        hpNonMemberInput.required = !isTerdaftar;

        if (isTerdaftar) {
            updateStatusMemberFromSelect();
        } else {
            currentIsMember = false;
        }
        hitungBiaya();
    }

    tipeTerdaftarRadio.addEventListener('change', toggleTipePelanggan);
    tipeNonMemberRadio.addEventListener('change', toggleTipePelanggan);
    toggleTipePelanggan();

    // Deteksi perubahan pelanggan
    pelangganSelect.addEventListener('change', function () {
        updateStatusMemberFromSelect();
        hitungBiaya();
    });

    function hitungBiaya() {
        const selectedLayanan = layananSelect.options[layananSelect.selectedIndex];
        const hargaPerKg = parseFloat(selectedLayanan.dataset.harga) || 0;
        const berat = parseFloat(beratInput.value) || 0;

        const subtotal = hargaPerKg * berat;
        
        // Diskon 5% untuk Member
        let diskon = 0;
        if (currentIsMember) {
            diskon = subtotal * 0.05;
        }

        const total = subtotal - diskon;

        hargaKgLabel.innerText = 'Rp ' + Math.round(hargaPerKg).toLocaleString('id-ID');
        subtotalEl.innerText   = 'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
        diskonEl.innerText     = '- Rp ' + Math.round(diskon).toLocaleString('id-ID');
        totalBayarEl.innerText = 'Rp ' + Math.round(total).toLocaleString('id-ID');
    }

    layananSelect.addEventListener('change', hitungBiaya);
    beratInput.addEventListener('input', hitungBiaya);
});
</script>

<?php include 'components/footer.php'; ?>
