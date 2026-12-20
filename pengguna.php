<?php
require_once 'koneksi.php';
cekOwner();

$pesan = '';
$tipePesan = '';

// Proses aksi pengelolaan pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validasiCsrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama       = trim($_POST['nama'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if ($nama === '' || $username === '' || $password === '') {
            $pesan = 'Nama, username, dan password wajib diisi!';
            $tipePesan = 'danger';
        } elseif (strlen($password) < 6) {
            $pesan = 'Password minimal 6 karakter!';
            $tipePesan = 'danger';
        } elseif ($password !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak cocok!';
            $tipePesan = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'karyawan')");
                $stmt->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);
                $pesan = 'Akun karyawan <b>' . htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') . '</b> berhasil ditambahkan.';
                $tipePesan = 'success';
            } catch (PDOException $e) {
                $pesan = ($e->getCode() === '23000') ? 'Username sudah digunakan!' : 'Gagal menambahkan akun karyawan.';
                $tipePesan = 'danger';
            }
        }
    }

    if ($aksi === 'reset_password') {
        $idUser     = (int)($_POST['id_user'] ?? 0);
        $password   = $_POST['password_baru'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        $stmt = $pdo->prepare("SELECT nama, role FROM users WHERE id_user = ? LIMIT 1");
        $stmt->execute([$idUser]);
        $target = $stmt->fetch();

        if (!$target || $target['role'] !== 'karyawan') {
            $pesan = 'Akun karyawan tidak ditemukan!';
            $tipePesan = 'danger';
        } elseif (strlen($password) < 6) {
            $pesan = 'Password baru minimal 6 karakter!';
            $tipePesan = 'danger';
        } elseif ($password !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak cocok!';
            $tipePesan = 'danger';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $idUser]);
            hapusSesiUser($pdo, $idUser);
            $pesan = 'Password <b>' . htmlspecialchars($target['nama'], ENT_QUOTES, 'UTF-8') . '</b> berhasil direset. Semua sesi login karyawan tersebut telah diakhiri.';
            $tipePesan = 'success';
        }
    }

    if ($aksi === 'hapus') {
        $idUser = (int)($_POST['id_user'] ?? 0);
        $stmt = $pdo->prepare("SELECT nama, role FROM users WHERE id_user = ? LIMIT 1");
        $stmt->execute([$idUser]);
        $target = $stmt->fetch();

        if (!$target) {
            $pesan = 'Akun tidak ditemukan!';
            $tipePesan = 'danger';
        } elseif ($target['role'] !== 'karyawan' || $idUser === (int)$_SESSION['user_id']) {
            $pesan = 'Akun owner tidak dapat dihapus!';
            $tipePesan = 'danger';
        } else {
            try {
                $pdo->prepare("DELETE FROM users WHERE id_user = ?")->execute([$idUser]);
                $pesan = 'Akun karyawan <b>' . htmlspecialchars($target['nama'], ENT_QUOTES, 'UTF-8') . '</b> berhasil dihapus.';
                $tipePesan = 'success';
            } catch (PDOException $e) {
                $pesan = 'Gagal menghapus akun karyawan.';
                $tipePesan = 'danger';
            }
        }
    }

    if ($aksi === 'akhiri_sesi') {
        $idSesi = trim($_POST['id_sesi'] ?? '');
        if ($idSesi === '' || $idSesi === session_id()) {
            $pesan = 'Sesi tidak valid!';
            $tipePesan = 'danger';
        } else {
            $stmt = $pdo->prepare("
                DELETE s FROM user_sessions s
                JOIN users u ON u.id_user = s.id_user
                WHERE s.id_sesi = ? AND u.role = 'karyawan'
            ");
            $stmt->execute([$idSesi]);
            if ($stmt->rowCount() > 0) {
                $pesan = 'Sesi login karyawan berhasil diakhiri.';
                $tipePesan = 'success';
            } else {
                $pesan = 'Sesi login tidak ditemukan!';
                $tipePesan = 'danger';
            }
        }
    }
}

$daftarPengguna = $pdo->query("
    SELECT id_user, nama, username, role, created_at
    FROM users
    ORDER BY FIELD(role, 'owner', 'karyawan'), nama ASC
")->fetchAll();

$daftarSesi = $pdo->query("
    SELECT s.*, u.nama, u.username, u.role,
           (s.last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS online
    FROM user_sessions s
    JOIN users u ON u.id_user = s.id_user
    WHERE s.last_activity >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY online DESC, s.last_activity DESC
")->fetchAll();

include 'components/header.php';
include 'components/sidebar.php';
?>

<!-- AREA KONTEN UTAMA -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Manajemen Pengguna</h3>
            <p class="text-muted small mb-0">Kelola akun karyawan, reset password, dan pantau sesi login.</p>
        </div>
        <button type="button" class="btn btn-primary fw-bold px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPengguna">
            <i class="bi bi-person-plus-fill me-1"></i> + Tambah Karyawan
        </button>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= $pesan ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- DAFTAR PENGGUNA -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center gap-2">
            <i class="bi bi-people-fill text-primary fs-5"></i>
            <h6 class="fw-bold mb-0 text-dark">Daftar Pengguna</h6>
            <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size: 0.78rem;">
                <?= count($daftarPengguna) ?> Data
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4">Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Dibuat</th>
                            <th class="text-end pe-4" style="width: 250px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarPengguna as $u): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark"><?= htmlspecialchars($u['nama']) ?></td>
                                <td><code class="text-primary"><?= htmlspecialchars($u['username']) ?></code></td>
                                <td>
                                    <?php if ($u['role'] === 'owner'): ?>
                                        <span class="badge bg-warning text-dark">OWNER</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">KARYAWAN</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                <td class="text-end pe-4">
                                    <?php if ($u['role'] === 'karyawan'): ?>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-warning fw-semibold btn-reset-password"
                                                    data-id="<?= (int)$u['id_user'] ?>"
                                                    data-nama="<?= htmlspecialchars($u['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-username="<?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-key me-1"></i>Reset Password
                                            </button>
                                            <button type="button" class="btn btn-outline-danger fw-semibold btn-hapus-pengguna"
                                                    data-id="<?= (int)$u['id_user'] ?>"
                                                    data-nama="<?= htmlspecialchars($u['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-trash3 me-1"></i>Hapus
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="bi bi-shield-lock me-1"></i>Akun Owner dilindungi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- DAFTAR SESI LOGIN -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person-check-fill text-success fs-5"></i>
                <h6 class="fw-bold mb-0 text-dark">Sesi Login Pengguna</h6>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size: 0.78rem;">
                    <?= count($daftarSesi) ?> Sesi
                </span>
            </div>
            <span class="small text-muted ms-auto">Online jika aktif dalam 15 menit terakhir.</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-modern">
                    <thead>
                        <tr>
                            <th class="ps-4">Pengguna</th>
                            <th>Waktu Login</th>
                            <th>Aktivitas Terakhir</th>
                            <th>IP Address</th>
                            <th>Perangkat</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarSesi)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <span class="fw-semibold">Belum ada catatan sesi login.</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarSesi as $s): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($s['nama']) ?></div>
                                        <div class="small text-muted">
                                            <code><?= htmlspecialchars($s['username']) ?></code> &middot; <?= strtoupper(htmlspecialchars($s['role'])) ?>
                                        </div>
                                    </td>
                                    <td class="small"><?= date('d/m/Y H:i', strtotime($s['login_at'])) ?></td>
                                    <td class="small"><?= date('d/m/Y H:i', strtotime($s['last_activity'])) ?></td>
                                    <td class="small font-monospace"><?= htmlspecialchars($s['ip_address'] ?: '-') ?></td>
                                    <td class="small text-secondary" style="max-width: 260px;">
                                        <span class="d-inline-block text-truncate" style="max-width: 260px;"
                                              title="<?= htmlspecialchars($s['user_agent'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($s['user_agent'] ?: '-') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int)$s['online'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Online
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Offline</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if ($s['id_sesi'] === session_id()): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Sesi Ini</span>
                                        <?php elseif ($s['role'] === 'karyawan'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger fw-semibold btn-akhiri-sesi"
                                                    data-sesi="<?= htmlspecialchars($s['id_sesi'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-nama="<?= htmlspecialchars($s['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-box-arrow-right me-1"></i>Akhiri
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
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

<!-- MODAL TAMBAH KARYAWAN -->
<div class="modal fade" id="modalTambahPengguna" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-1"></i> Tambah Akun Karyawan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="nama" name="nama" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Contoh: budi" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-0">
                        <label for="konfirmasi_password" class="form-label">Konfirmasi Password *</label>
                        <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" minlength="6" placeholder="Ulangi password" required>
                    </div>
                    <small class="text-muted d-block mt-3">Akun baru otomatis memiliki role <b>Karyawan</b>.</small>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Karyawan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL RESET PASSWORD -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-key me-1"></i> Reset Password Karyawan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="aksi" value="reset_password">
                <input type="hidden" name="id_user" id="reset_id_user">
                <div class="modal-body p-4">
                    <div class="alert alert-info small py-2">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Semua sesi login karyawan ini akan diakhiri setelah password direset.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Karyawan</label>
                        <input type="text" class="form-control bg-light" id="reset_nama" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control bg-light font-monospace" id="reset_username" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="password_baru" class="form-label">Password Baru *</label>
                        <input type="password" class="form-control" id="password_baru" name="password_baru" minlength="6" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-0">
                        <label for="konfirmasi_reset" class="form-label">Konfirmasi Password Baru *</label>
                        <input type="password" class="form-control" id="konfirmasi_reset" name="konfirmasi_password" minlength="6" placeholder="Ulangi password baru" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-bold">Simpan Password Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS / AKHIRI SESI -->
<div class="modal fade" id="modalKonfirmasiAksi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content delete-confirmation-modal shadow-lg rounded-4">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3 bg-danger-subtle text-danger"
                     style="width: 76px; height: 76px;">
                    <i class="bi bi-exclamation-triangle-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="judulKonfirmasiAksi">Hapus data ini?</h5>
                <p class="text-muted mb-4" id="pesanKonfirmasiAksi">Tindakan ini tidak dapat dibatalkan.</p>
                <form method="POST" action="" id="formKonfirmasiAksi" class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="aksi" id="konfirmasiAksi">
                    <input type="hidden" name="id_user" id="konfirmasiIdUser">
                    <input type="hidden" name="id_sesi" id="konfirmasiIdSesi">
                    <button type="button" class="btn btn-light border fw-semibold px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4" id="tombolKonfirmasiAksi">
                        <i class="bi bi-trash3 me-1"></i> Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resetModal = new bootstrap.Modal(document.getElementById('modalResetPassword'));
    document.querySelectorAll('.btn-reset-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('reset_id_user').value = this.dataset.id;
            document.getElementById('reset_nama').value = this.dataset.nama;
            document.getElementById('reset_username').value = this.dataset.username;
            document.getElementById('password_baru').value = '';
            document.getElementById('konfirmasi_reset').value = '';
            resetModal.show();
        });
    });

    const konfirmasiModal = new bootstrap.Modal(document.getElementById('modalKonfirmasiAksi'));
    const formKonfirmasi = document.getElementById('formKonfirmasiAksi');

    function bukaKonfirmasi(aksi, judul, pesan, labelTombol, ikon) {
        formKonfirmasi.elements['aksi'].value = aksi;
        document.getElementById('judulKonfirmasiAksi').textContent = judul;
        document.getElementById('pesanKonfirmasiAksi').textContent = pesan;
        document.getElementById('tombolKonfirmasiAksi').innerHTML = '<i class="bi ' + ikon + ' me-1"></i> ' + labelTombol;
        konfirmasiModal.show();
    }

    document.querySelectorAll('.btn-hapus-pengguna').forEach(function (btn) {
        btn.addEventListener('click', function () {
            formKonfirmasi.elements['id_user'].value = this.dataset.id;
            formKonfirmasi.elements['id_sesi'].value = '';
            bukaKonfirmasi(
                'hapus',
                'Hapus Akun Karyawan?',
                'Akun "' + this.dataset.nama + '" akan dihapus permanen. Riwayat transaksi yang pernah dibuat tetap tersimpan.',
                'Ya, Hapus',
                'bi-trash3'
            );
        });
    });

    document.querySelectorAll('.btn-akhiri-sesi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            formKonfirmasi.elements['id_user'].value = '';
            formKonfirmasi.elements['id_sesi'].value = this.dataset.sesi;
            bukaKonfirmasi(
                'akhiri_sesi',
                'Akhiri Sesi Login?',
                'Sesi login "' + this.dataset.nama + '" akan langsung diakhiri dan pengguna harus login ulang.',
                'Ya, Akhiri',
                'bi-box-arrow-right'
            );
        });
    });
});
</script>

<?php include 'components/footer.php'; ?>
