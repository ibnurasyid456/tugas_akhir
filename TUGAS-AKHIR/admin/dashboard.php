<?php
session_start();
include "../config/koneksi.php";

// proteksi halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* =====================
   QUERY RINGKASAN DATA
   ===================== */

// jumlah laboratorium
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM laboratorium WHERE status = 'aktif'");
$stmt->execute();
$lab = $stmt->get_result()->fetch_assoc();
$totalLab = $lab['total'] ?? 0;
$stmt->close();

// jumlah inventaris
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM inventaris");
$stmt->execute();
$inv = $stmt->get_result()->fetch_assoc();
$totalInv = $inv['total'] ?? 0;
$stmt->close();

// jumlah peminjaman pending
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Pending'");
$stmt->execute();
$pem = $stmt->get_result()->fetch_assoc();
$totalPem = $pem['total'] ?? 0;
$stmt->close();

// jumlah barang yang sedang dipinjam
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam'");
$stmt->execute();
$dipinjam = $stmt->get_result()->fetch_assoc();
$totalDipinjam = $dipinjam['total'] ?? 0;
$stmt->close();

// jumlah pengguna
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM users WHERE status = 'aktif'");
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$totalUser = $user['total'] ?? 0;
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Admin | Inventaris Lab</title>

<style>
body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #f1f5f9;
}

/* HEADER */
.header {
    background: linear-gradient(90deg, #0d47a1, #1565c0);
    color: white;
    padding: 20px 30px;
}
.header h1 {
    margin: 0;
    font-size: 22px;
}
.header small {
    opacity: 0.9;
}

/* CONTAINER */
.container {
    padding: 30px;
}

/* SUMMARY */
.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px,1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.summary-card {
    background: #ffffff;
    padding: 20px;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
}
.summary-card h3 {
    margin: 0;
    font-size: 28px;
    color: #0d47a1;
}
.summary-card p {
    margin: 5px 0 0;
    color: #555;
}

/* MENU */
.menu {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}
.menu a {
    display: block;
    padding: 25px;
    background: #e3f2fd;
    color: #0d47a1;
    text-decoration: none;
    border-radius: 14px;
    text-align: center;
    font-weight: bold;
    font-size: 16px;
    transition: all 0.2s ease;
}
.menu a:hover {
    background: #bbdefb;
    transform: translateY(-4px);
}

/* FOOTER */
.footer {
    margin-top: 30px;
    display: flex;
    justify-content: flex-end;
}
.logout-btn {
    background: #e53935;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 10px;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
}
.logout-btn:hover {
    background: #c62828;
}
</style>
</head>

<body>

<div class="header">
    <h1>Dashboard Admin</h1>
    <small>Sistem Inventaris Laboratorium</small>
</div>

<div class="container">

    <!-- RINGKASAN DATA -->
    <div class="summary">
        <div class="summary-card">
            <h3><?= $totalUser ?></h3>
            <p>Pengguna Aktif</p>
        </div>
        <div class="summary-card">
            <h3><?= $totalLab ?></h3>
            <p>Laboratorium</p>
        </div>
        <div class="summary-card">
            <h3><?= $totalInv ?></h3>
            <p>Barang Inventaris</p>
        </div>
        <div class="summary-card">
            <h3><?= $totalPem ?></h3>
            <p>Peminjaman Pending</p>
        </div>
        <div class="summary-card">
            <h3><?= $totalDipinjam ?></h3>
            <p>Barang Sedang Dipinjam</p>
        </div>
    </div>

    <!-- MENU -->
    <div class="menu">
        <a href="pengguna.php">👤 Manajemen Pengguna</a>
        <a href="laboratorium.php">🏫 Data Laboratorium</a>
        <a href="inventaris.php">📦 Data Inventaris</a>
        <a href="peminjaman.php">📋 Peminjaman</a>
        <a href="laporan.php">📊 Laporan</a>
    </div>

    <!-- LOGOUT -->
    <div class="footer">
        <a class="logout-btn" href="../auth/logout.php">Logout</a>
    </div>

</div>

</body>
</html>