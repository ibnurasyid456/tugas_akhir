<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = $_POST['role'] ?? 'petugas';

// Validasi
if (empty($username) || empty($password) || empty($nama_lengkap)) {
    header("Location: pengguna.php?error=Data tidak lengkap");
    exit;
}

// FORCE role menjadi 'petugas' (hanya admin yang bisa dibuat saat install)
$role = 'petugas';
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$check = $stmt->get_result();
if ($check->num_rows > 0) {
    header("Location: pengguna.php?error=Username sudah terdaftar");
    $stmt->close();
    exit;
}
$stmt->close();

// Hash password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Insert ke database dengan prepared statement
$stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, email, role) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $username, $hashed_password, $nama_lengkap, $email, $role);

if ($stmt->execute()) {
    header("Location: pengguna.php");
} else {
    header("Location: pengguna.php?error=Gagal menambah pengguna");
}
$stmt->close();
exit;
?>
