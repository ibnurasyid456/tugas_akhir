<?php
session_start();
include "../config/koneksi.php";

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if (empty($username) || empty($password)) {
    header("Location: login.php?error=Username dan password harus diisi");
    exit;
}

// Gunakan prepared statement untuk mencegah SQL injection
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if ($data && password_verify($password, $data['password'])) {
    $_SESSION['login'] = true;
    $_SESSION['user_id'] = $data['id'];
    $_SESSION['username'] = $data['username'];
    $_SESSION['role'] = $data['role'];

    header("Location: ../index.php");
    exit;
} else {
    header("Location: login.php?error=Username atau password salah");
    exit;
}
$stmt->close();
?>