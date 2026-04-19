<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil data pengguna
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

// Jumlah peminjaman aktif
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE user_id = ? AND status != 'Dikembalikan' AND status != 'Ditolak'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pem = $stmt->get_result()->fetch_assoc();
$peminjaman_aktif = $pem['total'] ?? 0;
$stmt->close();

// Jumlah peminjaman pending
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE user_id = ? AND status = 'Pending'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc();
$pending_count = $pending['total'] ?? 0;
$stmt->close();

// Jumlah pengembalian menunggu
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE user_id = ? AND status IN ('Disetujui', 'Dipinjam')");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$kembali = $stmt->get_result()->fetch_assoc();
$kembali_count = $kembali['total'] ?? 0;
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Petugas | Inventaris Lab</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f1f5f9; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 22px; margin: 0; }
        .header .user-info { text-align: right; }
        
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 20px; margin-bottom: 30px; }
        .summary-card { background: #ffffff; padding: 20px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
        .summary-card h3 { margin: 0; font-size: 28px; color: #0d47a1; }
        .summary-card p { margin: 5px 0 0; color: #555; }
        
        .menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; }
        .menu a { display: block; padding: 25px; background: #e3f2fd; color: #0d47a1; text-decoration: none; border-radius: 14px; text-align: center; font-weight: bold; font-size: 16px; transition: all 0.2s ease; }
        .menu a:hover { background: #bbdefb; transform: translateY(-4px); }
        
        .footer { margin-top: 30px; display: flex; justify-content: flex-end; gap: 10px; }
        .logout-btn { background: #e53935; color: white; border: none; padding: 12px 22px; border-radius: 10px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .logout-btn:hover { background: #c62828; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h1>Dashboard Petugas</h1>
        <small>Sistem Inventaris Laboratorium</small>
    </div>
    <div class="user-info">
        <p style="margin: 0;">Selamat datang, <strong><?= htmlspecialchars($user['nama_lengkap'] ?? '') ?></strong></p>
        <small><?= htmlspecialchars($user['email'] ?? '') ?></small>
    </div>
</div>

<div class="container">

    <!-- RINGKASAN DATA -->
    <div class="summary">
        <div class="summary-card">
            <h3><?= $peminjaman_aktif ?></h3>
            <p>Peminjaman Aktif</p>
        </div>
        <div class="summary-card">
            <h3><?= $pending_count ?></h3>
            <p>Menunggu Persetujuan</p>
        </div>
        <div class="summary-card">
            <h3><?= $kembali_count ?></h3>
            <p>Menunggu Pengembalian</p>
        </div>
    </div>

    <!-- MENU -->
    <div class="menu">
        <a href="peminjaman.php">📋 Daftar Peminjaman</a>
        <a href="pengembalian.php">✅ Pengembalian Barang</a>
    </div>

    <!-- LOGOUT -->
    <div class="footer">
        <a class="logout-btn" href="../auth/logout.php">Logout</a>
    </div>

</div>

</body>
</html>