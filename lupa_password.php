<?php
require_once 'koneksi.php';

// Jika sudah login, arahkan ke dashboard
if (!empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$info  = '';

// Fungsi helper untuk bersihkan session reset
function clearResetSession() {
    unset(
        $_SESSION['reset_user_id'],
        $_SESSION['reset_username'],
        $_SESSION['reset_nama'],
        $_SESSION['reset_otp'],
        $_SESSION['reset_otp_exp']
    );
}

// Batalkan proses reset & kembali ke langkah 1
if (isset($_GET['batal'])) {
    clearResetSession();
    header("Location: lupa_password.php");
    exit;
}

// Proses Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // LANGKAH 1: Cek Username & Generate OTP Demo
    if ($aksi === 'kirim_otp' || $aksi === 'kirim_ulang') {
        $username = ($aksi === 'kirim_ulang')
            ? ($_SESSION['reset_username'] ?? '')
            : trim($_POST['username'] ?? '');

        if ($username === '') {
            $error = 'Username wajib diisi!';
        } else {
            $stmt = $pdo->prepare("SELECT id_user, nama, username, role FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Username tidak ditemukan di sistem!';
            } else {
                $otp = (string) random_int(100000, 999999);
                $_SESSION['reset_user_id']  = $user['id_user'];
                $_SESSION['reset_username'] = $user['username'];
                $_SESSION['reset_nama']     = $user['nama'];
                $_SESSION['reset_otp']      = $otp;
                $_SESSION['reset_otp_exp']  = time() + 300; // Berlaku 5 menit

                $info = ($aksi === 'kirim_ulang')
                    ? 'Kode OTP baru berhasil dibuat.'
                    : 'Kode OTP verifikasi berhasil dibuat.';
            }
        }
    }

    // LANGKAH 2: Verifikasi OTP & Simpan Password Baru
    if ($aksi === 'reset_password') {
        $otpInput        = trim($_POST['otp'] ?? '');
        $passwordBaru    = $_POST['password_baru'] ?? '';
        $konfirmasiPass  = $_POST['konfirmasi_password'] ?? '';

        if (empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_otp'])) {
            $error = 'Sesi reset password tidak ditemukan. Silakan ulangi dari awal.';
        } elseif (time() > ($_SESSION['reset_otp_exp'] ?? 0)) {
            $error = 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.';
        } elseif (!hash_equals($_SESSION['reset_otp'], $otpInput)) {
            $error = 'Kode OTP tidak sesuai! Periksa kembali kode OTP Anda.';
        } elseif (strlen($passwordBaru) < 6) {
            $error = 'Password baru minimal harus 6 karakter!';
        } elseif ($passwordBaru !== $konfirmasiPass) {
            $error = 'Konfirmasi password tidak cocok!';
        } else {
            $hashBaru = password_hash($passwordBaru, PASSWORD_BCRYPT);
            $stmtUpd  = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $stmtUpd->execute([$hashBaru, $_SESSION['reset_user_id']]);
            hapusSesiUser($pdo, (int)$_SESSION['reset_user_id']);

            clearResetSession();
            header("Location: login.php?reset=sukses");
            exit;
        }
    }
}

$step = (!empty($_SESSION['reset_user_id']) && !empty($_SESSION['reset_otp'])) ? 2 : 1;
$sisaDetik = $step === 2 ? max(0, ($_SESSION['reset_otp_exp'] ?? 0) - time()) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Laundry App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .card-header-custom {
            background-color: #2c3e50;
            color: #ffffff;
            padding: 26px 25px 18px;
            text-align: center;
        }
        .otp-demo-box {
            background-color: #eff6ff;
            border: 1.5px dashed #3b82f6;
            border-radius: 10px;
            padding: 12px 14px;
        }
        .otp-code {
            font-size: 1.5rem;
            letter-spacing: 5px;
            font-weight: 800;
            color: #1d4ed8;
            font-family: monospace;
        }
    </style>
</head>
<body>

<div class="reset-card">
    <div class="card-header-custom">
        <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle mb-2" style="width: 56px; height: 56px;">
            <i class="bi bi-shield-lock-fill fs-3 text-primary"></i>
        </div>
        <h4 class="fw-bold mb-1">Reset Password</h4>
        <p class="text-white-50 small mb-0">
            <?= $step === 1 ? 'Langkah 1: Verifikasi Username Akun' : 'Langkah 2: Masukkan OTP & Password Baru' ?>
        </p>
    </div>

    <div class="card-body p-4">
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show small py-2" role="alert">
                <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($info): ?>
            <div class="alert alert-info alert-dismissible fade show small py-2" role="alert">
                <i class="bi bi-info-circle-fill me-1"></i> <?= htmlspecialchars($info) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- FORM LANGKAH 1: INPUT USERNAME -->
            <form method="POST" action="lupa_password.php">
                <input type="hidden" name="aksi" value="kirim_otp">
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold small text-secondary">Username Akun</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Contoh: owner atau karyawan" required autofocus>
                    </div>
                    <small class="text-muted">Sistem akan membuat kode OTP 6 digit untuk verifikasi demo.</small>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary fw-semibold py-2">
                        <i class="bi bi-send me-1"></i> Kirim Kode OTP
                    </button>
                    <a href="login.php" class="btn btn-outline-secondary py-2">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Login
                    </a>
                </div>
            </form>

        <?php else: ?>
            <!-- KOTAK SIMULASI OTP UNTUK DEMO LOKAL -->
            <div class="otp-demo-box mb-3 text-center">
                <div class="small fw-bold text-primary mb-1">
                    <i class="bi bi-envelope-paper-fill me-1"></i> Simulasi Kotak Masuk OTP (Mode Demo)
                </div>
                <div class="small text-muted mb-1">
                    Akun: <b><?= htmlspecialchars($_SESSION['reset_nama']) ?></b> (<code><?= htmlspecialchars($_SESSION['reset_username']) ?></code>)
                </div>
                <div class="otp-code my-1" id="demoOtpText"><?= htmlspecialchars($_SESSION['reset_otp']) ?></div>
                <div class="d-flex justify-content-center align-items-center gap-2 mt-2">
                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="isiOtomatisOtp()">
                        <i class="bi bi-clipboard-check me-1"></i> Isi OTP Otomatis
                    </button>
                    <span class="small text-muted">Berlaku <?= ceil($sisaDetik / 60) ?> menit</span>
                </div>
            </div>

            <!-- FORM LANGKAH 2: INPUT OTP & PASSWORD BARU -->
            <form method="POST" action="lupa_password.php">
                <input type="hidden" name="aksi" value="reset_password">
                <div class="mb-3">
                    <label for="otp" class="form-label fw-semibold small text-secondary">Kode OTP (6 Digit)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-key"></i></span>
                        <input type="text" class="form-control font-monospace fw-bold" id="otp" name="otp" maxlength="6" placeholder="Masukkan 6 digit OTP" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password_baru" class="form-label fw-semibold small text-secondary">Password Baru</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password_baru" name="password_baru" minlength="6" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="konfirmasi_password" class="form-label fw-semibold small text-secondary">Konfirmasi Password Baru</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" minlength="6" placeholder="Ulangi password baru" required>
                    </div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-success fw-semibold py-2">
                        <i class="bi bi-check-circle me-1"></i> Simpan Password Baru
                    </button>
                </div>
            </form>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <form method="POST" action="lupa_password.php" class="m-0">
                    <input type="hidden" name="aksi" value="kirim_ulang">
                    <button type="submit" class="btn btn-link btn-sm text-decoration-none p-0">
                        <i class="bi bi-arrow-clockwise me-1"></i> Kirim Ulang OTP
                    </button>
                </form>
                <a href="lupa_password.php?batal=1" class="small text-danger text-decoration-none">
                    Ganti Username / Batal
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function isiOtomatisOtp() {
    var otp = document.getElementById('demoOtpText');
    var input = document.getElementById('otp');
    if (otp && input) {
        input.value = otp.innerText.trim();
        document.getElementById('password_baru').focus();
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
