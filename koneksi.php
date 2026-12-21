<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = '127.0.0.1';
$dbname   = 'db_laudry';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}

// Tabel sesi login dibuat otomatis agar database yang sudah berjalan tetap mendukung manajemen sesi.
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `user_sessions` (
        `id_sesi` VARCHAR(128) NOT NULL,
        `id_user` INT NOT NULL,
        `login_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `last_activity` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `ip_address` VARCHAR(45) NULL,
        `user_agent` VARCHAR(255) NULL,
        PRIMARY KEY (`id_sesi`),
        KEY `idx_sesi_user` (`id_user`),
        KEY `idx_sesi_activity` (`last_activity`),
        CONSTRAINT `fk_sesi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Catat sesi login aktif pengguna
function catatSesiLogin($pdo, $idUser) {
    // Bersihkan catatan sesi lama agar tabel tidak menumpuk.
    $pdo->exec("DELETE FROM user_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt = $pdo->prepare("
        INSERT INTO user_sessions (id_sesi, id_user, login_at, last_activity, ip_address, user_agent)
        VALUES (?, ?, NOW(), NOW(), ?, ?)
        ON DUPLICATE KEY UPDATE
            id_user = VALUES(id_user),
            login_at = NOW(),
            last_activity = NOW(),
            ip_address = VALUES(ip_address),
            user_agent = VALUES(user_agent)
    ");
    $stmt->execute([
        session_id(),
        $idUser,
        $_SERVER['REMOTE_ADDR'] ?? '',
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

// Hapus catatan sesi login tertentu (default: sesi saat ini)
function hapusSesiLogin($pdo, $idSesi = null) {
    $idSesi = $idSesi ?? session_id();
    if ($idSesi === '') {
        return;
    }
    $pdo->prepare("DELETE FROM user_sessions WHERE id_sesi = ?")->execute([$idSesi]);
}

// Hapus semua sesi login milik satu pengguna
function hapusSesiUser($pdo, $idUser) {
    $pdo->prepare("DELETE FROM user_sessions WHERE id_user = ?")->execute([$idUser]);
}

// Token CSRF untuk form pengelolaan pengguna
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validasiCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// Cek autentikasi
function cekLogin() {
    global $pdo;
    if (empty($_SESSION['user_id']) || session_id() === '') {
        header("Location: login.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT 1 FROM user_sessions WHERE id_sesi = ? AND id_user = ? LIMIT 1");
    $stmt->execute([session_id(), $_SESSION['user_id']]);
    if (!$stmt->fetchColumn()) {
        $_SESSION = [];
        session_destroy();
        header("Location: login.php");
        exit;
    }

    $pdo->prepare("UPDATE user_sessions SET last_activity = NOW() WHERE id_sesi = ?")->execute([session_id()]);
}

// Cek otorisasi role Owner
function cekOwner() {
    cekLogin();
    if (($_SESSION['role'] ?? '') !== 'owner') {
        $_SESSION['flash_error'] = 'Akses ditolak. Halaman ini hanya untuk Owner.';
        header('Location: index.php');
        exit;
    }
}

// Format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Format ID Pelanggan
function generateIdPelanggan($pdo, $status_member = 'Member') {
    $prefix = ($status_member === 'Member') ? 'IDM-' : 'CUST-';
    $tglBln = date('dm'); // Format hari & bulan, misal: 0112
    $pattern = $prefix . $tglBln . '-%';

    $stmt = $pdo->prepare("SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan LIKE :pattern ORDER BY id_pelanggan DESC LIMIT 1");
    $stmt->execute(['pattern' => $pattern]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $parts = explode('-', $last);
        $lastNumber = (int)end($parts);
        $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $newNumber = '001';
    }

    return $prefix . $tglBln . '-' . $newNumber;
}

// Format ID 
// Makna: TRX 
function generateIdTransaksi($pdo) {
    $tgl = date('Ymd');
    $pattern = 'TRX-' . $tgl . '-%';

    $stmt = $pdo->prepare("SELECT id_transaksi FROM transaksi WHERE id_transaksi LIKE :pattern ORDER BY id_transaksi DESC LIMIT 1");
    $stmt->execute(['pattern' => $pattern]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $parts = explode('-', $last);
        $lastNumber = (int)end($parts);
        $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $newNumber = '001';
    }

    return 'TRX-' . $tgl . '-' . $newNumber;
}
