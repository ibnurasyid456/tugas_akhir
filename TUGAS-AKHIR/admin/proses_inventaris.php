<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$lab_id = (int)$_POST['lab_id'];
$nama_barang = trim($_POST['nama_barang'] ?? '');
$kategori = trim($_POST['kategori'] ?? '');
$jumlah = (int)($_POST['jumlah'] ?? 0);
$harga = (int)($_POST['harga'] ?? 0);
$no_seri = trim($_POST['no_seri'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

// Validasi
if (empty($lab_id) || empty($nama_barang) || empty($kategori) || $jumlah <= 0) {
    header("Location: inventaris.php?error=Data tidak lengkap");
    exit;
}

// Query insert dengan prepared statement
$stmt = $conn->prepare("INSERT INTO inventaris (lab_id, nama_barang, kategori, jumlah, harga, no_seri, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isisiss", $lab_id, $nama_barang, $kategori, $jumlah, $harga, $no_seri, $keterangan);

if ($stmt->execute()) {
    header("Location: inventaris.php");
} else {
    header("Location: inventaris.php?error=Gagal menambah inventaris");
}
$stmt->close();
exit;
?>
