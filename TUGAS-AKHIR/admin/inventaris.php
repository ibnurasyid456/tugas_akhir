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
    $stmt = $conn->prepare("DELETE FROM inventaris WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: inventaris.php");
    exit;
}

// PROSES UPDATE KONDISI dengan prepared statement
if (isset($_POST['update_kondisi'])) {
    $id = (int)$_POST['inventaris_id'];
    $kondisi_lama = $_POST['kondisi_lama'];
    $kondisi_baru = $_POST['kondisi_baru'];
    $keterangan = $_POST['keterangan'];
    $user_id = (int)$_SESSION['user_id'];
    
    // Update inventaris
    $stmt = $conn->prepare("UPDATE inventaris SET kondisi = ? WHERE id = ?");
    $stmt->bind_param("si", $kondisi_baru, $id);
    $stmt->execute();
    $stmt->close();
    
    // Catat riwayat
    $stmt = $conn->prepare("INSERT INTO riwayat_kondisi (inventaris_id, kondisi_lama, kondisi_baru, keterangan, user_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isssi", $id, $kondisi_lama, $kondisi_baru, $keterangan, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: inventaris.php");
    exit;
}

// FILTER LAB
$lab_filter = $_GET['lab'] ?? '';

// AMBIL DATA LABORATORIUM UNTUK FILTER
$labs = [];
$lquery = "SELECT * FROM laboratorium WHERE status='aktif' ORDER BY nama_lab ASC";
$lresult = mysqli_query($conn, $lquery);
while ($row = mysqli_fetch_assoc($lresult)) {
    $labs[] = $row;
}

// AMBIL DATA INVENTARIS dengan prepared statement
$inventaris = [];
if ($lab_filter) {
    $stmt = $conn->prepare("SELECT i.*, l.nama_lab FROM inventaris i LEFT JOIN laboratorium l ON i.lab_id=l.id WHERE lab_id = ? ORDER BY i.tgl_dibuat DESC");
    $stmt->bind_param("i", $lab_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $inventaris[] = $row;
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT i.*, l.nama_lab FROM inventaris i LEFT JOIN laboratorium l ON i.lab_id=l.id ORDER BY i.tgl_dibuat DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $inventaris[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Inventaris</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; }
        .header h1 { font-size: 24px; margin: 0; }
        
        .container { padding: 30px; max-width: 1400px; margin: 0 auto; }
        
        .filters { display: flex; gap: 10px; margin: 20px 0; }
        .filters select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        
        .btn-group { margin: 20px 0; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #0d47a1; color: white; }
        .btn-primary:hover { background: #0a3a7d; }
        .btn-info { background: #1976d2; color: white; }
        .btn-info:hover { background: #1565c0; }
        .btn-danger { background: #e53935; color: white; }
        .btn-danger:hover { background: #c62828; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #444; }
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th { background: #0d47a1; color: white; padding: 15px; text-align: left; font-size: 13px; }
        td { padding: 12px 15px; border-bottom: 1px solid #ddd; font-size: 13px; }
        tr:hover { background: #f9f9f9; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; }
        .close { float: right; font-size: 28px; cursor: pointer; }
        .modal input, .modal select, .modal textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; font-family: Arial; }
        
        .badge { padding: 5px 10px; border-radius: 3px; font-size: 11px; color: white; }
        .badge-baik { background: #43a047; }
        .badge-ringan { background: #ffa726; }
        .badge-berat { background: #e53935; }
        .badge-hilang { background: #666; }
    </style>
</head>
<body>

<div class="header">
    <h1>📦 Data Inventaris</h1>
</div>

<div class="container">
    <div class="filters">
        <select onchange="window.location='?lab='+this.value">
            <option value="">-- Semua Laboratorium --</option>
            <?php foreach ($labs as $lab): ?>
                <option value="<?= $lab['id'] ?>" <?= $lab_filter == $lab['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lab['nama_lab']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="btn-group">
        <button class="btn btn-primary" onclick="showModal()">+ Tambah Inventaris</button>
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Lab</th>
                <th>Kategori</th>
                <th>Jumlah</th>
                <th>Kondisi</th>
                <th>Harga</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($inventaris as $inv): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($inv['nama_barang']) ?></td>
                <td><?= htmlspecialchars($inv['nama_lab']) ?></td>
                <td><?= htmlspecialchars($inv['kategori']) ?></td>
                <td><?= $inv['jumlah'] ?></td>
                <td>
                    <span class="badge badge-<?= strtolower(str_replace(' ', '', $inv['kondisi'])) ?>">
                        <?= $inv['kondisi'] ?>
                    </span>
                </td>
                <td>Rp <?= number_format($inv['harga'], 0, ',', '.') ?></td>
                <td style="width: 200px;">
                    <button class="btn btn-info" onclick="showKondisiModal(<?= $inv['id'] ?>, '<?= $inv['kondisi'] ?>')">Ubah Kondisi</button>
                    <a href="?delete=<?= $inv['id'] ?>" class="btn btn-danger" onclick="return confirm('Hapus?')">Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH INVENTARIS -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hideModal()">&times;</span>
        <h3>Tambah Inventaris</h3>
        <form method="POST" action="proses_inventaris.php">
            <select name="lab_id" required>
                <option value="">-- Pilih Laboratorium --</option>
                <?php foreach ($labs as $lab): ?>
                    <option value="<?= $lab['id'] ?>"><?= htmlspecialchars($lab['nama_lab']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="nama_barang" placeholder="Nama Barang" required>
            <input type="text" name="kategori" placeholder="Kategori" required>
            <input type="number" name="jumlah" placeholder="Jumlah" required>
            <input type="number" name="harga" placeholder="Harga" required>
            <input type="text" name="no_seri" placeholder="No. Seri (Optional)">
            <textarea name="keterangan" placeholder="Keterangan" rows="3"></textarea>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan</button>
        </form>
    </div>
</div>

<!-- MODAL UBAH KONDISI -->
<div id="kondisiModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="hideKondisiModal()">&times;</span>
        <h3>Ubah Kondisi Barang</h3>
        <form method="POST" action="inventaris.php">
            <input type="hidden" id="inventaris_id" name="inventaris_id">
            <label>Kondisi Lama:</label>
            <input type="text" id="kondisi_lama" name="kondisi_lama" readonly>
            
            <label>Kondisi Baru:</label>
            <select name="kondisi_baru" required>
                <option value="">-- Pilih Kondisi --</option>
                <option value="Baik">Baik</option>
                <option value="Rusak Ringan">Rusak Ringan</option>
                <option value="Rusak Berat">Rusak Berat</option>
                <option value="Hilang">Hilang</option>
            </select>
            
            <textarea name="keterangan" placeholder="Keterangan Perubahan" rows="3" required></textarea>
            <button type="submit" name="update_kondisi" class="btn btn-primary" style="width: 100%;">Update</button>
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

function showKondisiModal(id, kondisi) {
    document.getElementById('inventaris_id').value = id;
    document.getElementById('kondisi_lama').value = kondisi;
    document.getElementById('kondisiModal').classList.add('show');
}

function hideKondisiModal() {
    document.getElementById('kondisiModal').classList.remove('show');
}

window.onclick = function(event) {
    const modal = document.getElementById('modal');
    const kondisiModal = document.getElementById('kondisiModal');
    if (event.target === modal) modal.classList.remove('show');
    if (event.target === kondisiModal) kondisiModal.classList.remove('show');
}
</script>

</body>
</html>