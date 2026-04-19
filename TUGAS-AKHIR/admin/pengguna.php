<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// PROSES DELETE dengan prepared statement
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: pengguna.php");
    exit;
}

// PROSES UPDATE STATUS dengan prepared statement
if (isset($_GET['status'])) {
    $id = (int)$_GET['id'];
    $status = $_GET['status'];
    
    // Cek apakah user adalah admin - jangan bisa di-disable
    $check = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();
    $user_check = $result->fetch_assoc();
    $check->close();
    
    // Jika admin, tolak perubahan status
    if ($user_check['role'] === 'admin') {
        header("Location: pengguna.php?error=Admin tidak bisa diubah statusnya");
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: pengguna.php");
    exit;
}

// AMBIL DATA PENGGUNA dengan prepared statement
$stmt = $conn->prepare("SELECT * FROM users ORDER BY tgl_dibuat DESC");
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Pengguna</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; }
        .header h1 { font-size: 24px; margin: 0; }
        
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        .btn-group { margin: 20px 0; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #0d47a1; color: white; }
        .btn-primary:hover { background: #0a3a7d; }
        .btn-danger { background: #e53935; color: white; }
        .btn-danger:hover { background: #c62828; }
        .btn-success { background: #43a047; color: white; }
        .btn-success:hover { background: #2e7d32; }
        .btn-warning { background: #ffa726; color: white; }
        .btn-warning:hover { background: #ff8a1f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #444; }
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th { background: #0d47a1; color: white; padding: 15px; text-align: left; }
        td { padding: 12px 15px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 500px; }
        .close { float: right; font-size: 28px; cursor: pointer; }
        .modal input, .modal select { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        
        .badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; color: white; }
        .badge-admin { background: #0d47a1; }
        .badge-petugas { background: #43a047; }
        .badge-aktif { background: #43a047; }
        .badge-nonaktif { background: #e53935; }
    </style>
</head>
<body>

<div class="header">
    <h1>📋 Manajemen Pengguna</h1>
</div>

<div class="container">
    <?php 
    $error = $_GET['error'] ?? '';
    $success = $_GET['success'] ?? '';
    ?>
    <?php if ($error): ?>
    <div style="background: #ffebee; color: #c62828; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #ef5350;">
        ⚠️ <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div style="background: #e8f5e9; color: #2e7d32; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #66bb6a;">
        ✅ <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>
    
    <div class="btn-group">
        <button class="btn btn-primary" onclick="showModal()">+ Tambah Pengguna</button>
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($users as $user): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($user['username'] ?? '') ?></td>
                <td><?= htmlspecialchars($user['nama_lengkap'] ?? '') ?></td>
                <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                <td><span class="badge badge-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                <td><span class="badge badge-<?= $user['status'] ?>"><?= ucfirst($user['status']) ?></span></td>
                <td>
                    <?php if ($user['role'] == 'petugas'): ?>
                        <?php if ($user['status'] == 'aktif'): ?>
                            <a href="?status=nonaktif&id=<?= $user['id'] ?>" class="btn btn-warning" onclick="return confirm('Nonaktifkan pengguna ini?')">Nonaktifkan</a>
                        <?php else: ?>
                            <a href="?status=aktif&id=<?= $user['id'] ?>" class="btn btn-success">Aktifkan</a>
                        <?php endif; ?>
                        <a href="?delete=<?= $user['id'] ?>" class="btn btn-danger" onclick="return confirm('Hapus pengguna ini?')">Hapus</a>
                    <?php else: ?>
                        <span style="color: #999;">Admin (Terlindungi)</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH PENGGUNA -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hideModal()">&times;</span>
        <h3>Tambah Pengguna Baru</h3>
        <form method="POST" action="proses_pengguna.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="nama_lengkap" placeholder="Nama Lengkap" required>
            <input type="email" name="email" placeholder="Email" required>
            <select name="role" required>
                <option value="">-- Pilih Role --</option>
                <option value="petugas">Petugas</option>
                <option value="petugas">Petugas</option>
            </select>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan</button>
        </form>
    </div>
</div>

<script>
function showModal() {
    document.getElementById('modal').classList.add('show');
}

function hideModal() {
    document.getElementById('modal').classList.remove('show');
}

window.onclick = function(event) {
    const modal = document.getElementById('modal');
    if (event.target === modal) {
        modal.classList.remove('show');
    }
}
</script>

</body>
</html>
