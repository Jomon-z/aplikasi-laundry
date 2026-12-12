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

// Cek autentikasi
function cekLogin() {
    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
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
