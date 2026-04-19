<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil user_id dari session
$user_id = $_SESSION['user_id'] ?? 0;

// PROSES PENGAJUAN PEMINJAMAN
if (isset($_POST['ajukan_peminjaman'])) {
    $inventaris_id = (int)$_POST['inventaris_id'];
    $jumlah = (int)$_POST['jumlah'];
    $tgl_pengembalian = $_POST['tgl_pengembalian'];
    $keterangan = trim($_POST['keterangan'] ?? '');
    
    // Validasi
    if (empty($inventaris_id) || $jumlah <= 0 || empty($tgl_pengembalian)) {
        $error = "Data tidak lengkap";
    } else {
        // Insert peminjaman dengan prepared statement
        $stmt = $conn->prepare("INSERT INTO peminjaman (inventaris_id, user_id, jumlah, tgl_pengembalian_jadwal, keterangan) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $inventaris_id, $user_id, $jumlah, $tgl_pengembalian, $keterangan);
        
        if ($stmt->execute()) {
            $success = "Pengajuan peminjaman berhasil! Menunggu persetujuan admin.";
        } else {
            $error = "Gagal mengajukan peminjaman";
        }
        $stmt->close();
    }
}

// Ambil data laboratorium
$labs = [];
$lquery = "SELECT * FROM laboratorium WHERE status='aktif' ORDER BY nama_lab ASC";
$lresult = mysqli_query($conn, $lquery);
while ($row = mysqli_fetch_assoc($lresult)) {
    $labs[] = $row;
}

// Filter lab
$lab_filter = $_POST['lab_filter'] ?? $_GET['lab'] ?? '';

// Ambil data inventaris berdasarkan lab filter
$inventaris = [];
if ($lab_filter) {
    $stmt = $conn->prepare("SELECT i.*, l.nama_lab FROM inventaris i LEFT JOIN laboratorium l ON i.lab_id=l.id WHERE i.lab_id = ? ORDER BY i.nama_barang ASC");
    $stmt->bind_param("i", $lab_filter);
    $stmt->execute();
    $iresult = $stmt->get_result();
    while ($row = $iresult->fetch_assoc()) {
        $inventaris[] = $row;
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT i.*, l.nama_lab FROM inventaris i LEFT JOIN laboratorium l ON i.lab_id=l.id ORDER BY i.nama_barang ASC");
    $stmt->execute();
    $iresult = $stmt->get_result();
    while ($row = $iresult->fetch_assoc()) {
        $inventaris[] = $row;
    }
    $stmt->close();
}

// Ambil data peminjaman milik user ini dengan prepared statement
$stmt = $conn->prepare("SELECT p.*, i.nama_barang, l.nama_lab FROM peminjaman p LEFT JOIN inventaris i ON p.inventaris_id=i.id LEFT JOIN laboratorium l ON i.lab_id=l.id WHERE p.user_id = ? ORDER BY p.tgl_peminjaman DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$peminjaman_list = [];
while ($row = $result->fetch_assoc()) {
    $peminjaman_list[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengajuan Peminjaman</title>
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
        
        .badge { padding: 5px 10px; border-radius: 3px; font-size: 11px; color: white; }
        .badge-pending { background: #ffa726; }
        .badge-disetujui { background: #43a047; }
        .badge-dipinjam { background: #1976d2; }
        .badge-ditolak { background: #e53935; }
        
        .success { background: #c8e6c9; color: #2e7d32; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #ffcdd2; color: #c62828; padding: 15px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>

<div class="header">
    <h1>📋 Pengajuan Peminjaman Barang</h1>
</div>

<div class="container">
    <?php if (!empty($success)): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- FORM PENGAJUAN PEMINJAMAN -->
    <div class="card">
        <h3>📝 Ajukan Peminjaman Barang</h3>
        <form method="POST">
            <div>
                <label>Pilih Laboratorium:</label>
                <select name="lab_filter" onchange="this.form.submit()">
                    <option value="">-- Pilih Laboratorium --</option>
                    <?php foreach ($labs as $lab): ?>
                        <option value="<?= $lab['id'] ?>" <?= $lab_filter == $lab['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($lab['nama_lab']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <?php if ($lab_filter && count($inventaris) > 0): ?>
        <form method="POST">
            <div>
                <label>Pilih Barang:</label>
                <select name="inventaris_id" required onchange="updateJumlah()">
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($inventaris as $inv): ?>
                        <option value="<?= $inv['id'] ?>" data-max="<?= $inv['jumlah'] ?>">
                            <?= htmlspecialchars($inv['nama_barang']) ?> (Stok: <?= $inv['jumlah'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Jumlah Peminjaman:</label>
                <input type="number" name="jumlah" min="1" required>
                <small>Masukkan jumlah yang ingin dipinjam</small>
            </div>

            <div>
                <label>Jadwal Pengembalian:</label>
                <input type="date" name="tgl_pengembalian" required>
            </div>

            <div>
                <label>Keterangan (Opsional):</label>
                <textarea name="keterangan" rows="3" placeholder="Jelaskan keperluan peminjaman..."></textarea>
            </div>

            <button type="submit" name="ajukan_peminjaman" class="btn btn-primary">✓ Ajukan Peminjaman</button>
        </form>
        <?php elseif ($lab_filter): ?>
            <p style="color: #e53935; margin-top: 15px;">Tidak ada barang tersedia di laboratorium ini.</p>
        <?php endif; ?>
    </div>

    <!-- DAFTAR PEMINJAMAN -->
    <div class="card">
        <h3>📦 Riwayat Peminjaman Saya</h3>
        
        <?php if (count($peminjaman_list) > 0): ?>
        <table>
            <tr>
                <th>No</th>
                <th>Barang</th>
                <th>Laboratorium</th>
                <th>Jumlah</th>
                <th>Tgl Peminjaman</th>
                <th>Jadwal Pengembalian</th>
                <th>Status</th>
            </tr>
            <?php $no = 1; foreach ($peminjaman_list as $pem): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($pem['nama_barang']) ?></td>
                <td><?= htmlspecialchars($pem['nama_lab']) ?></td>
                <td><?= $pem['jumlah'] ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_peminjaman'])) ?></td>
                <td><?= date('d/m/Y', strtotime($pem['tgl_pengembalian_jadwal'])) ?></td>
                <td>
                    <span class="badge badge-<?= strtolower(str_replace(' ', '', $pem['status'])) ?>">
                        <?= $pem['status'] ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">Anda belum memiliki peminjaman.</p>
        <?php endif; ?>
    </div>

    <!-- TOMBOL KEMBALI -->
    <a href="dashboard.php" class="btn btn-back">← Kembali ke Dashboard</a>

</div>

<script>
function updateJumlah() {
    const select = document.querySelector('select[name="inventaris_id"]');
    const maxJumlah = select.options[select.selectedIndex].dataset.max;
    const jumlahInput = document.querySelector('input[name="jumlah"]');
    if (jumlahInput) {
        jumlahInput.max = maxJumlah;
    }
}
</script>

</body>
</html>