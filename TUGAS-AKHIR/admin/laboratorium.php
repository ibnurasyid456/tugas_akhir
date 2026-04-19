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
    $stmt = $conn->prepare("DELETE FROM laboratorium WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: laboratorium.php");
    exit;
}

// PROSES UPDATE STATUS dengan prepared statement
if (isset($_GET['togglestatus'])) {
    $id = (int)$_GET['id'];
    $status = $_GET['status'];
    $stmt = $conn->prepare("UPDATE laboratorium SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: laboratorium.php");
    exit;
}

// AMBIL DATA LABORATORIUM
$query = "SELECT * FROM laboratorium ORDER BY tgl_dibuat DESC";
$result = mysqli_query($conn, $query);
$labs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $labs[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Laboratorium</title>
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
        .btn-warning { background: #ffa726; color: white; }
        .btn-warning:hover { background: #ff8a1f; }
        .btn-success { background: #43a047; color: white; }
        .btn-success:hover { background: #2e7d32; }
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
        .modal input, .modal textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; font-family: Arial; }
        
        .badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; color: white; }
        .badge-aktif { background: #43a047; }
        .badge-nonaktif { background: #e53935; }
    </style>
</head>
<body>

<div class="header">
    <h1>🏫 Data Laboratorium</h1>
</div>

<div class="container">
    <div class="btn-group">
        <button class="btn btn-primary" onclick="showModal()">+ Tambah Lab</button>
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Laboratorium</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($labs as $lab): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($lab['nama_lab']) ?></td>
                <td><?= htmlspecialchars(substr($lab['deskripsi'] ?? '', 0, 30) . '...') ?></td>
                <td><span class="badge badge-<?= $lab['status'] ?>"><?= ucfirst($lab['status']) ?></span></td>
                <td style="width: 280px;">
                    <?php if ($lab['status'] == 'aktif'): ?>
                        <a href="?togglestatus&id=<?= $lab['id'] ?>&status=nonaktif" class="btn btn-warning" onclick="return confirm('Nonaktifkan Lab ini?')">Nonaktifkan</a>
                    <?php else: ?>
                        <a href="?togglestatus&id=<?= $lab['id'] ?>&status=aktif" class="btn btn-success">Aktifkan</a>
                    <?php endif; ?>
                    <a href="?delete=<?= $lab['id'] ?>" class="btn btn-danger" onclick="return confirm('Hapus Lab ini?')">Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH LAB -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hideModal()">&times;</span>
        <h3>Tambah Laboratorium</h3>
        <form method="POST" action="proses_laboratorium.php">
            <input type="text" name="nama_lab" placeholder="Nama Laboratorium" required>
            <textarea name="deskripsi" placeholder="Deskripsi" rows="4"></textarea>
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
