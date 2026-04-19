<?php
session_start();
include "../config/koneksi.php";

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';
$role = $_POST['role'] ?? '';

// Validasi input
if (empty($username) || empty($email) || empty($password) || empty($password_confirm) || empty($role)) {
    header("Location: register.php?error=Semua field harus diisi");
    exit;
}

// Validasi panjang username
if (strlen($username) < 3) {
    header("Location: register.php?error=Username minimal 3 karakter");
    exit;
}

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?error=Format email tidak valid");
    exit;
}

// Validasi panjang password
if (strlen($password) < 6) {
    header("Location: register.php?error=Password minimal 6 karakter");
    exit;
}

// Validasi kesamaan password
if ($password !== $password_confirm) {
    header("Location: register.php?error=Password dan konfirmasi password tidak sama");
    exit;
}

// Cek username sudah terdaftar dengan prepared statement
$stmt = $conn->prepare("SELECT username FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    header("Location: register.php?error=Username sudah terdaftar");
    $stmt->close();
    exit;
}
$stmt->close();

// Cek email sudah terdaftar dengan prepared statement
$stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    header("Location: register.php?error=Email sudah terdaftar");
    $stmt->close();
    exit;
}
$stmt->close();

// Hash password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert ke database dengan prepared statement
$stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $username, $email, $password_hash, $role);

if ($stmt->execute()) {
    header("Location: login.php?success=Pendaftaran berhasil, silakan login");
    exit;
} else {
    header("Location: register.php?error=Terjadi kesalahan saat pendaftaran");
    exit;
}
$stmt->close();
?>

