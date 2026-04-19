<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// PROSES PENGEMBALIAN
if (isset($_POST['proses_pengembalian'])) {
    $peminjaman_id = (int)$_POST['peminjaman_id'];
    $jumlah_dikembalikan = (int)$_POST['jumlah_dikembalikan'];
    $kondisi_barang = $_POST['kondisi_barang'];
    $catatan = trim($_POST['catatan'] ?? '');
    
    if ($jumlah_dikembalikan <= 0) {
        $error = "Jumlah pengembalian tidak valid";
    } else {
        // Insert pengembalian dengan prepared statement
        $stmt = $conn->prepare("INSERT INTO pengembalian (peminjaman_id, jumlah_dikembalikan, kondisi_barang, catatan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $peminjaman_id, $jumlah_dikembalikan, $kondisi_barang, $catatan);
        
        if ($stmt->execute()) {
            // Update status peminjaman menjadi Dikembalikan dengan prepared statement
            $update_stmt = $conn->prepare("UPDATE peminjaman SET status = 'Dikembalikan' WHERE id = ?");
            $update_stmt->bind_param("i", $peminjaman_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $success = "Pengembalian barang berhasil dicatat!";
        } else {
            $error = "Gagal mencatat pengembalian";
        }
        $stmt->close();
    }
}

// Ambil peminjaman yang sudah disetujui dan sedang dipinjam dengan prepared statement
$stmt = $conn->prepare("SELECT p.*, i.nama_barang, l.nama_lab FROM peminjaman p LEFT JOIN inventaris i ON p.inventaris_id=i.id LEFT JOIN laboratorium l ON i.lab_id=l.id WHERE p.user_id = ? AND p.status IN ('Disetujui', 'Dipinjam') ORDER BY p.tgl_peminjaman DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$peminjaman_list = [];
while ($row = $result->fetch_assoc()) {
    $peminjaman_list[] = $row;
}
$stmt->close();

// Ambil riwayat pengembalian dengan prepared statement
$stmt = $conn->prepare("SELECT pg.*, p.inventaris_id, i.nama_barang FROM pengembalian pg LEFT JOIN peminjaman p ON pg.peminjaman_id=p.id LEFT JOIN inventaris i ON p.inventaris_id=i.id WHERE p.user_id = ? ORDER BY pg.tgl_pengembalian DESC LIMIT 20");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$riwayat_result = $stmt->get_result();
$riwayat_list = [];
while ($row = $riwayat_result->fetch_assoc()) {
    $riwayat_list[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengembalian Barang</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; }
        .header h1 { font-size: 24px; margin: 0; }
        
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        .card { background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .card h3 { color: #0d47a1; margin-bottom: 15px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #0d47a1; color: white; }
        .btn-primary:hover { background: #0a3a7d; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #444; }
        
        form { display: flex; flex-direction: column; gap: 12px; }
        form input, form select, form textarea { padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: Arial; }
        form label { font-weight: bold; color: #333; }
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; }
        th { background: #0d47a1; color: white; padding: 15px; text-align: left; }
        td { padding: 12px 15px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        
        .alert { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #c8e6c9; color: #2e7d32; }
        .error { background: #ffcdd2; color: #c62828; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 500px; }
        .close { float: right; font-size: 28px; cursor: pointer; }
    </style>
</head>
<body>

<div class="header">
    <h1>✅ Pengembalian Barang</h1>
</div>

<div class="container">
    <?php if (!empty($success)): ?>
    <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- DAFTAR PEMINJAMAN AKTIF -->
    <div class="card">
        <h3>📦 Barang Yang Sedang Dipinjam</h3>
        
        <?php if (count($peminjaman_list) > 0): ?>
        <table>
            <tr>
                <th>No</th>
                <th>Barang</th>
                <th>Laboratorium</th>
                <th>Jumlah</th>
                <th>Tgl Peminjaman</th>
                <th>Jadwal Pengembalian</th>
                <th>Aksi</th>
            </tr>
            <?php $no = 1; foreach ($peminjaman_list as $pem): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($pem['nama_barang'] ?? '') ?></td>
                <td><?= htmlspecialchars($pem['nama_lab'] ?? '') ?></td>
                <td><?= $pem['jumlah'] ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_peminjaman'])) ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_pengembalian_jadwal'])) ?></td>
                <td>
                    <button class="btn btn-primary" onclick="showModal(<?= $pem['id'] ?>, <?= $pem['jumlah'] ?>)">
                        Kembalikan
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">Anda tidak memiliki peminjaman yang aktif.</p>
        <?php endif; ?>
    </div>

    <!-- RIWAYAT PENGEMBALIAN -->
    <?php if (count($riwayat_list) > 0): ?>
    <div class="card">
        <h3>📋 Riwayat Pengembalian</h3>
        
        <table>
            <tr>
                <th>No</th>
                <th>Barang</th>
                <th>Jumlah Dikembalikan</th>
                <th>Kondisi</th>
                <th>Tgl Pengembalian</th>
            </tr>
            <?php $no = 1; foreach ($riwayat_list as $riwayat): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($riwayat['nama_barang']) ?></td>
                <td><?= $riwayat['jumlah_dikembalikan'] ?></td>
                <td><?= htmlspecialchars($riwayat['kondisi_barang']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($riwayat['tgl_pengembalian'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>

    <!-- TOMBOL KEMBALI -->
    <a href="dashboard.php" class="btn btn-back">← Kembali ke Dashboard</a>
</div>

<!-- MODAL PENGEMBALIAN -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hideModal()">&times;</span>
        <h3>Form Pengembalian Barang</h3>
        <form method="POST">
            <input type="hidden" id="peminjaman_id" name="peminjaman_id">
            
            <label>Jumlah Kembalikan:</label>
            <input type="number" id="jumlah_dikembalikan" name="jumlah_dikembalikan" min="1" required>
            <small id="max_jumlah"></small>
            
            <label>Kondisi Barang:</label>
            <select name="kondisi_barang" required>
                <option value="">-- Pilih Kondisi --</option>
                <option value="Baik">Baik</option>
                <option value="Rusak Ringan">Rusak Ringan</option>
                <option value="Rusak Berat">Rusak Berat</option>
                <option value="Hilang">Hilang</option>
            </select>
            
            <label>Catatan (Opsional):</label>
            <textarea name="catatan" rows="3" placeholder="Deskripsi kondisi barang atau catatan lainnya"></textarea>
            
            <button type="submit" name="proses_pengembalian" class="btn btn-primary">✓ Simpan Pengembalian</button>
        </form>
    </div>
</div>

<script>
function showModal(peminjamanId, jumlah) {
    document.getElementById('peminjaman_id').value = peminjamanId;
    document.getElementById('jumlah_dikembalikan').max = jumlah;
    document.getElementById('max_jumlah').textContent = 'Maksimal: ' + jumlah;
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