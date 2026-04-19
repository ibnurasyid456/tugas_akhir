<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// PROSES PERSETUJUAN PEMINJAMAN dengan prepared statement
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $filter = $_GET['status'] ?? '';
    $stmt = $conn->prepare("UPDATE peminjaman SET status = 'Disetujui' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: peminjaman.php?status=" . urlencode('Disetujui'));
    exit;
}

// PROSES PENOLAKAN PEMINJAMAN dengan prepared statement
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $filter = $_GET['status'] ?? '';
    $stmt = $conn->prepare("UPDATE peminjaman SET status = 'Ditolak' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: peminjaman.php?status=" . urlencode('Ditolak'));
    exit;
}

// PROSES MARKING SEBAGAI DIPINJAM
if (isset($_GET['take'])) {
    $id = (int)$_GET['take'];
    $stmt = $conn->prepare("UPDATE peminjaman SET status = 'Dipinjam' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: peminjaman.php?status=" . urlencode('Dipinjam'));
    exit;
}

// FILTER STATUS
$status_filter = $_GET['status'] ?? '';

// AMBIL DATA PEMINJAMAN dengan prepared statement
$peminjaman = [];
if ($status_filter) {
    $stmt = $conn->prepare("SELECT p.*, i.nama_barang, u.nama_lengkap FROM peminjaman p LEFT JOIN inventaris i ON p.inventaris_id=i.id LEFT JOIN users u ON p.user_id=u.id WHERE p.status = ? ORDER BY p.tgl_peminjaman DESC");
    $stmt->bind_param("s", $status_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $peminjaman[] = $row;
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT p.*, i.nama_barang, u.nama_lengkap FROM peminjaman p LEFT JOIN inventaris i ON p.inventaris_id=i.id LEFT JOIN users u ON p.user_id=u.id ORDER BY p.tgl_peminjaman DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $peminjaman[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Peminjaman</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; }
        .header h1 { font-size: 24px; margin: 0; }
        
        .container { padding: 30px; max-width: 1400px; margin: 0 auto; }
        
        .filters { margin: 20px 0; display: flex; gap: 10px; flex-wrap: wrap; }
        .filters a { padding: 12px 20px; border-radius: 5px; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.3s; }
        .filters a.active { background: #0d47a1; color: white; }
        .filters a { background: #e3f2fd; color: #0d47a1; }
        .filters a:hover { background: #0d47a1; color: white; }
        
        .btn-group { margin: 20px 0; display: flex; gap: 10px; }
        .btn { padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; transition: all 0.3s; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #444; }
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th { background: #0d47a1; color: white; padding: 15px; text-align: left; font-size: 13px; font-weight: 600; }
        td { padding: 12px 15px; border-bottom: 1px solid #ddd; font-size: 13px; }
        tr:hover { background: #f9f9f9; }
        
        .badge { padding: 6px 12px; border-radius: 4px; font-size: 12px; color: white; font-weight: 500; display: inline-block; }
        .badge-pending { background: #ff9800; }
        .badge-disetujui { background: #4caf50; }
        .badge-dipinjam { background: #2196f3; }
        .badge-dikembalikan { background: #9c27b0; }
        .badge-ditolak { background: #f44336; }
        
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-action { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s; text-decoration: none; display: inline-block; }
        .btn-approve { background: #4caf50; color: white; }
        .btn-approve:hover { background: #45a049; }
        .btn-take { background: #2196f3; color: white; }
        .btn-take:hover { background: #0b7dda; }
        .btn-reject { background: #f44336; color: white; }
        .btn-reject:hover { background: #da190b; }
    </style>
</head>
<body>

<div class="header">
    <h1>📋 Manajemen Peminjaman</h1>
</div>

<div class="container">
    <div class="filters">
        <a href="peminjaman.php" class="<?= $status_filter == '' ? 'active' : '' ?>">Semua</a>
        <a href="?status=Pending" class="<?= $status_filter == 'Pending' ? 'active' : '' ?>">Pending</a>
        <a href="?status=Dipinjam" class="<?= $status_filter == 'Dipinjam' ? 'active' : '' ?>">Dipinjam</a>
        <a href="?status=Dikembalikan" class="<?= $status_filter == 'Dikembalikan' ? 'active' : '' ?>">Dikembalikan</a>
    </div>

    <div class="btn-group">
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Peminjam</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Tanggal Peminjaman</th>
                <th>Jadwal Pengembalian</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($peminjaman as $pem): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($pem['nama_lengkap'] ?? '') ?></td>
                <td><?= htmlspecialchars($pem['nama_barang'] ?? '') ?></td>
                <td><?= $pem['jumlah'] ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_peminjaman'])) ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_pengembalian_jadwal'])) ?></td>
                <td>
                    <span class="badge badge-<?= strtolower($pem['status']) ?>">
                        <?= $pem['status'] ?>
                    </span>
                </td>
                <td style="width: 250px;">
                    <div class="action-buttons">
                        <?php if ($pem['status'] == 'Pending'): ?>
                            <a href="?approve=<?= $pem['id'] ?>" class="btn-action btn-approve" onclick="return confirm('Setujui peminjaman ini?')">✓ Setujui</a>
                            <a href="?reject=<?= $pem['id'] ?>" class="btn-action btn-reject" onclick="return confirm('Tolak peminjaman ini?')">✗ Tolak</a>
                        <?php elseif ($pem['status'] == 'Disetujui'): ?>
                            <a href="?take=<?= $pem['id'] ?>" class="btn-action btn-take" onclick="return confirm('Tandai sebagai sudah dipinjam?')">📦 Ambil</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
