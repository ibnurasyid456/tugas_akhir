<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$nama_lab = trim($_POST['nama_lab'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');

// Validasi
if (empty($nama_lab)) {
    header("Location: laboratorium.php?error=Nama Lab tidak boleh kosong");
    exit;
}

// Query insert dengan prepared statement
$stmt = $conn->prepare("INSERT INTO laboratorium (nama_lab, lokasi, deskripsi) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $nama_lab, $lokasi, $deskripsi);

if ($stmt->execute()) {
    header("Location: laboratorium.php");
} else {
    header("Location: laboratorium.php?error=Gagal menambah laboratorium");
}
$stmt->close();
exit;
?>
