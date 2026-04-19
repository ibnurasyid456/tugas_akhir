<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

include "../config/koneksi.php";

// EXPORT EXCEL
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $type = $_GET['type'] ?? 'inventaris';
    
    if ($type == 'inventaris') {
        $query = "SELECT i.*, l.nama_lab FROM inventaris i LEFT JOIN laboratorium l ON i.lab_id=l.id ORDER BY i.tgl_dibuat DESC";
        $result = mysqli_query($conn, $query);
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Laporan_Inventaris_' . date('YmdHis') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr>";
        echo "<th>No</th><th>Nama Barang</th><th>Laboratorium</th><th>Kategori</th><th>Jumlah</th><th>Kondisi</th><th>Harga</th>";
        echo "</tr>";
        
        $no = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $no++ . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_barang'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_lab'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['kategori'] ?? '') . "</td>";
            echo "<td>" . $row['jumlah'] . "</td>";
            echo "<td>" . $row['kondisi'] . "</td>";
            echo "<td>" . $row['harga'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } elseif ($type == 'peminjaman') {
        $query = "SELECT p.*, i.nama_barang, u.nama_lengkap FROM peminjaman p 
                  LEFT JOIN inventaris i ON p.inventaris_id=i.id 
                  LEFT JOIN users u ON p.user_id=u.id ORDER BY p.tgl_peminjaman DESC";
        $result = mysqli_query($conn, $query);
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Laporan_Peminjaman_' . date('YmdHis') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr>";
        echo "<th>No</th><th>Peminjam</th><th>Barang</th><th>Jumlah</th><th>Tanggal Peminjaman</th><th>Jadwal Pengembalian</th><th>Status</th>";
        echo "</tr>";
        
        $no = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $no++ . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_lengkap'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_barang'] ?? '') . "</td>";
            echo "<td>" . $row['jumlah'] . "</td>";
            echo "<td>" . $row['tgl_peminjaman'] . "</td>";
            echo "<td>" . $row['tgl_pengembalian_jadwal'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } elseif ($type == 'kondisi') {
        $query = "SELECT kondisi, COUNT(*) as total FROM inventaris GROUP BY kondisi";
        $result = mysqli_query($conn, $query);
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Laporan_Kondisi_' . date('YmdHis') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr>";
        echo "<th>No</th><th>Kondisi</th><th>Jumlah Barang</th>";
        echo "</tr>";
        
        $no = 1;
        $total = 0;
        $kondisi_data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $kondisi_data[] = $row;
            $total += $row['total'];
        }
        
        foreach ($kondisi_data as $row) {
            $persen = $total > 0 ? round(($row['total'] / $total) * 100, 2) : 0;
            echo "<tr>";
            echo "<td>" . $no++ . "</td>";
            echo "<td>" . htmlspecialchars($row['kondisi'] ?? '') . "</td>";
            echo "<td>" . $row['total'] . " (" . $persen . "%)</td>";
            echo "</tr>";
        }
        echo "</table>";
    } elseif ($type == 'laboratorium') {
        $query = "SELECT l.nama_lab, COUNT(i.id) as total FROM inventaris i 
                  RIGHT JOIN laboratorium l ON i.lab_id=l.id 
                  GROUP BY l.id, l.nama_lab ORDER BY total DESC";
        $result = mysqli_query($conn, $query);
        
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Laporan_Laboratorium_' . date('YmdHis') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr>";
        echo "<th>No</th><th>Laboratorium</th><th>Jumlah Barang</th>";
        echo "</tr>";
        
        $no = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $no++ . "</td>";
            echo "<td>" . htmlspecialchars($row['nama_lab'] ?? 'Tanpa Lab') . "</td>";
            echo "<td>" . $row['total'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    exit;
}

// QUERY RINGKASAN
$stmt = $conn->prepare("SELECT COUNT(*) FROM inventaris");
$stmt->execute();
$total_barang = $stmt->get_result()->fetch_row()[0];

$stmt = $conn->prepare("SELECT SUM(jumlah) FROM inventaris");
$stmt->execute();
$total_unit = $stmt->get_result()->fetch_row()[0];

$stmt = $conn->prepare("SELECT COUNT(*) FROM laboratorium WHERE status='aktif'");
$stmt->execute();
$total_lab = $stmt->get_result()->fetch_row()[0];

$stmt = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE status='Disetujui'");
$stmt->execute();
$total_peminjaman = $stmt->get_result()->fetch_row()[0];

$kondisi = mysqli_query($conn, "SELECT kondisi, COUNT(*) as total FROM inventaris GROUP BY kondisi");
$lab = mysqli_query($conn, "SELECT l.id, l.nama_lab, COUNT(i.id) as total FROM inventaris i RIGHT JOIN laboratorium l ON i.lab_id=l.id GROUP BY l.id, l.nama_lab");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Inventaris</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header { background: linear-gradient(90deg, #0d47a1, #1565c0); color: white; padding: 20px 30px; }
        .header h1 { font-size: 24px; margin: 0; }
        
        .container { padding: 30px; max-width: 1200px; margin: 0 auto; }
        
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 20px; margin: 20px 0; }
        .summary-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .summary-card h3 { font-size: 28px; color: #0d47a1; margin: 0; }
        .summary-card p { color: #666; margin: 5px 0 0; }
        
        .btn-group { margin: 20px 0; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #0d47a1; color: white; }
        .btn-primary:hover { background: #0a3a7d; }
        .btn-success { background: #43a047; color: white; }
        .btn-success:hover { background: #2e7d32; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #444; }
        
        .report-section { background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .report-section h3 { color: #0d47a1; margin-bottom: 15px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #e3f2fd; color: #0d47a1; padding: 12px; text-align: left; border: 1px solid #ddd; }
        td { padding: 10px 12px; border: 1px solid #ddd; }
        tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>

<div class="header">
    <h1>📊 Laporan Inventaris</h1>
</div>

<div class="container">
    <!-- RINGKASAN -->
    <div class="summary">
        <div class="summary-card">
            <h3><?= $total_barang ?></h3>
            <p>Jenis Barang</p>
        </div>
        <div class="summary-card">
            <h3><?= $total_unit ?? 0 ?></h3>
            <p>Total Unit</p>
        </div>
        <div class="summary-card">
            <h3><?= $total_lab ?></h3>
            <p>Laboratorium Aktif</p>
        </div>
      
    </div>

    <!-- TOMBOL EXPORT -->
    <div class="btn-group">
        <a href="?export=excel&type=inventaris" class="btn btn-success">📥 Export Inventaris (Excel)</a>
        <a href="?export=excel&type=peminjaman" class="btn btn-success">📥 Export Peminjaman (Excel)</a>
        <a href="?export=excel&type=kondisi" class="btn btn-success">📥 Export Kondisi (Excel)</a>
        <a href="?export=excel&type=laboratorium" class="btn btn-success">📥 Export Laboratorium (Excel)</a>
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>

    <!-- LAPORAN KONDISI -->
    <div class="report-section">
        <h3>Statistik Berdasarkan Kondisi</h3>
        <table>
            <tr>
                <th>Kondisi</th>
                <th>Jumlah Barang</th>
                <th>Persentase</th>
            </tr>
            <?php 
            $total_kondisi = 0;
            $kondisi_data = [];
            while ($k = mysqli_fetch_assoc($kondisi)) {
                $kondisi_data[] = $k;
                $total_kondisi += $k['total'];
            }
            
            foreach ($kondisi_data as $k): 
                $persen = $total_kondisi > 0 ? round(($k['total'] / $total_kondisi) * 100, 2) : 0;
            ?>
            <tr>
                <td><?= htmlspecialchars($k['kondisi']) ?></td>
                <td><?= $k['total'] ?></td>
                <td><?= $persen ?>%</td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- LAPORAN LABORATORIUM -->
    <div class="report-section">
        <h3>Statistik Berdasarkan Laboratorium</h3>
        <table>
            <tr>
                <th>Laboratorium</th>
                <th>Jumlah Barang</th>
            </tr>
            <?php 
            while ($l = mysqli_fetch_assoc($lab)): 
                $lab_name = $l['nama_lab'] ?? 'Tanpa Lab';
            ?>
            <tr>
                <td><?= htmlspecialchars($lab_name) ?></td>
                <td><?= $l['total'] ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</body>
</html>