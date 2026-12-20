<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userName    = $_SESSION['nama'] ?? 'Petugas';
$userRole    = $_SESSION['role'] ?? 'karyawan';
?>
<!-- Sidebar Menu -->
<div class="sidebar d-flex flex-column justify-content-between p-3 text-white no-print">
    <div>
        <div class="d-flex align-items-center gap-2 mb-3 mt-1 px-2">
            <i class="bi bi-droplet-half fs-3 text-info"></i>
            <div>
                <h5 class="fw-bold mb-0 text-white">Laundry App</h5>
                <small class="text-white-50" style="font-size: 0.72rem;">Sistem Kasir & Laporan</small>
            </div>
        </div>
        <hr class="border-secondary opacity-50 my-3">
        <ul class="nav flex-column gap-1">
            <li class="nav-item">
                <a href="index.php" class="<?= ($currentPage === 'index.php') ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="kasir.php" class="<?= ($currentPage === 'kasir.php') ? 'active' : '' ?>">
                    <i class="bi bi-cart-plus"></i>
                    <span>Kasir (Transaksi)</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="riwayat.php" class="<?= ($currentPage === 'riwayat.php') ? 'active' : '' ?>">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Transaksi</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="pelanggan.php" class="<?= ($currentPage === 'pelanggan.php') ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Data Pelanggan</span>
                </a>
            </li>
            <?php if ($userRole === 'owner'): ?>
            <li class="nav-item">
                <a href="layanan.php" class="<?= ($currentPage === 'layanan.php') ? 'active' : '' ?>">
                    <i class="bi bi-tags"></i>
                    <span>Data Layanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="laporan.php" class="<?= ($currentPage === 'laporan.php') ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Laporan Keuangan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="pengguna.php" class="<?= ($currentPage === 'pengguna.php') ? 'active' : '' ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Manajemen Pengguna</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- User Profile & Tombol Logout Custom -->
    <div class="pt-3 border-top border-secondary border-opacity-50">
        <div class="d-flex align-items-center justify-content-between px-1">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 36px; height: 36px;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold small text-white text-truncate" title="<?= htmlspecialchars($userName) ?>"><?= htmlspecialchars($userName) ?></div>
                    <span class="badge <?= ($userRole === 'owner') ? 'bg-warning text-dark' : 'bg-info text-dark' ?>" style="font-size: 0.68rem;">
                        <?= strtoupper(htmlspecialchars($userRole)) ?>
                    </span>
                </div>
            </div>
            <!-- Tombol Logout yang membuka Custom Modal UI -->
            <button type="button" class="btn btn-sm btn-outline-danger p-1 px-2 flex-shrink-0" 
                    data-bs-toggle="modal" data-bs-target="#modalKonfirmasiLogout" 
                    title="Keluar / Logout">
                <i class="bi bi-box-arrow-right fs-6"></i>
            </button>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKonfirmasiHapus" tabindex="-1" aria-labelledby="judulKonfirmasiHapus" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content delete-confirmation-modal shadow-lg rounded-4">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3 bg-danger-subtle text-danger"
                     style="width: 76px; height: 76px;">
                    <i class="bi bi-trash3-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="judulKonfirmasiHapus">Hapus data ini?</h5>
                <p class="text-muted mb-4" id="pesanKonfirmasiHapus">Data yang dihapus tidak dapat dikembalikan.</p>
                <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border fw-semibold px-4" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <a href="#" class="btn btn-danger fw-bold px-4" id="tombolKonfirmasiHapus">
                        <i class="bi bi-trash3 me-1"></i> Ya, Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL POPUP LOGOUT CUSTOM (BUKAN BAWAAN BROWSER)         -->
<!-- ======================================================== -->
<div class="modal fade" id="modalKonfirmasiLogout" tabindex="-1" aria-labelledby="modalLogoutLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg text-center p-3" style="border-radius: 18px;">
            <div class="modal-body p-3">
                <!-- Icon Ilustrasi Logout -->
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 70px; height: 70px; background-color: #fee2e2; color: #dc2626;">
                    <i class="bi bi-box-arrow-right fs-1"></i>
                </div>

                <h5 class="fw-bold text-dark mb-2" id="modalLogoutLabel">Konfirmasi Keluar</h5>
                <p class="text-muted small mb-4">
                    Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem <b>Laundry App</b>?
                </p>

                <!-- Tombol Aksi Custom -->
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border fw-semibold flex-grow-1 py-2 text-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <a href="logout.php" class="btn btn-danger fw-bold flex-grow-1 py-2 shadow-sm">
                        Ya, Keluar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
