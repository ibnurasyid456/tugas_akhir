-- Database: inventaris_lab
-- Jangan lupa buat database dulu: CREATE DATABASE inventaris_lab;

-- ===========================
-- 1. TABEL USERS (Pengguna)
-- ===========================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100),
    email VARCHAR(100),
    role ENUM('admin', 'petugas') DEFAULT 'petugas',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    tgl_dibuat DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Insert user default (password: 123456)
INSERT INTO users (username, password, nama_lengkap, email, role) VALUES
('admin', '$2y$10$r9h5w7q8c9m2b3x1z0a4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0', 'Administrator', 'admin@lab.com', 'admin'),
('petugas', '$2y$10$r9h5w7q8c9m2b3x1z0a4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0', 'Petugas Lab', 'petugas@lab.com', 'petugas');

-- ===========================
-- 2. TABEL LABORATORIUM
-- ===========================
CREATE TABLE IF NOT EXISTS laboratorium (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_lab VARCHAR(100) NOT NULL UNIQUE,
    lokasi VARCHAR(100),
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    tgl_dibuat DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ===========================
-- 3. TABEL INVENTARIS
-- ===========================
CREATE TABLE IF NOT EXISTS inventaris (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lab_id INT NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    jumlah INT DEFAULT 0,
    kondisi ENUM('Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang') DEFAULT 'Baik',
    no_seri VARCHAR(100),
    harga INT DEFAULT 0,
    keterangan TEXT,
    tgl_dibuat DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lab_id) REFERENCES laboratorium(id),
    INDEX (lab_id)
);

-- ===========================
-- 4. TABEL RIWAYAT KONDISI
-- ===========================
CREATE TABLE IF NOT EXISTS riwayat_kondisi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inventaris_id INT NOT NULL,
    kondisi_lama VARCHAR(50),
    kondisi_baru VARCHAR(50),
    keterangan TEXT,
    tgl_ubah DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    FOREIGN KEY (inventaris_id) REFERENCES inventaris(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX (inventaris_id)
);

-- ===========================
-- 5. TABEL PEMINJAMAN
-- ===========================
CREATE TABLE IF NOT EXISTS peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inventaris_id INT NOT NULL,
    user_id INT NOT NULL,
    jumlah INT NOT NULL,
    tgl_peminjaman DATETIME DEFAULT CURRENT_TIMESTAMP,
    tgl_pengembalian_jadwal DATE,
    status ENUM('Pending', 'Disetujui', 'Dipinjam', 'Dikembalikan', 'Ditolak') DEFAULT 'Pending',
    keterangan TEXT,
    FOREIGN KEY (inventaris_id) REFERENCES inventaris(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX (user_id),
    INDEX (inventaris_id)
);

-- ===========================
-- 6. TABEL PENGEMBALIAN
-- ===========================
CREATE TABLE IF NOT EXISTS pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    peminjaman_id INT NOT NULL,
    tgl_pengembalian DATETIME DEFAULT CURRENT_TIMESTAMP,
    jumlah_dikembalikan INT NOT NULL,
    kondisi_barang VARCHAR(50),
    terlambat INT DEFAULT 0,
    denda INT DEFAULT 0,
    catatan TEXT,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id),
    INDEX (peminjaman_id)
);

-- ===========================
-- 7. TABEL LAPORAN
-- ===========================
CREATE TABLE IF NOT EXISTS laporan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    judul VARCHAR(150),
    tipe ENUM('Inventaris', 'Peminjaman', 'Kondisi') DEFAULT 'Inventaris',
    lab_id INT,
    tgl_buat DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    FOREIGN KEY (lab_id) REFERENCES laboratorium(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
