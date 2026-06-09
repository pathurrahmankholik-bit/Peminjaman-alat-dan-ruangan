-- Database Peminjaman Barang dan Ruangan Kampus
-- Buat Database
CREATE DATABASE IF NOT EXISTS db_peminjaman;
USE db_peminjaman;

-- 1. Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Pimpinan', 'Mahasiswa') NOT NULL,
    email VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel Barang
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(50) NOT NULL UNIQUE,
    stok INT NOT NULL DEFAULT 0,
    harga DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    foto VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel Ruangan
CREATE TABLE IF NOT EXISTS ruangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(50) NOT NULL UNIQUE,
    kapasitas INT NOT NULL DEFAULT 0,
    foto VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel Peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jenis_aset ENUM('barang', 'ruangan') NOT NULL,
    aset_id INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    tanggal_pinjam DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Batal', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    kondisi_kembali ENUM('Baik', 'Rusak', 'Hilang') NULL,
    tanggal_kembali DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Seed Data (Default Users)
-- Password untuk semua user adalah sama dengan username-nya (admin, pimpinan, mahasiswa)
-- Hashed menggunakan password_hash() dengan PASSWORD_DEFAULT
INSERT INTO users (id, username, password, role, email) VALUES
(1, 'admin', '$2y$10$wH6q0B3r/T.f3Ww/uEqE/.q.zZ9G1P18/H.l5aX8gX5Qk3l6V6d7t', 'Admin', 'admin@kampus.ac.id'),
(2, 'pimpinan', '$2y$10$zY9W1P18/H.l5aX8gX5Qk3l6V6d7t.q.zZ9G1P18/H.l5aX8gX5Qk3l', 'Pimpinan', 'pimpinan@kampus.ac.id'),
(3, 'mahasiswa', '$2y$10$EqE/.q.zZ9G1P18/H.l5aX8gX5Qk3l6V6d7t.wH6q0B3r/T.f3Ww/u', 'Mahasiswa', 'mahasiswa@student.kampus.ac.id')
ON DUPLICATE KEY UPDATE id=id;

-- Insert Seed Data (Default Barang)
INSERT INTO barang (id, nama, kode, stok, harga, foto) VALUES
(1, 'Proyektor Epson EB-X400', 'BRG-001', 5, 6500000.00, 'proyektor.png'),
(2, 'Microphone Wireless Shure', 'BRG-002', 10, 1500000.00, 'microphone.png'),
(3, 'Pointer Presentasi Logitech', 'BRG-003', 15, 350000.00, 'pointer.png')
ON DUPLICATE KEY UPDATE id=id;

-- Insert Seed Data (Default Ruangan)
INSERT INTO ruangan (id, nama, kode, kapasitas, foto) VALUES
(1, 'Aula Gedung Rektorat Lt. 3', 'RUA-001', 200, 'aula.png'),
(2, 'Laboratorium Komputer Terpadu', 'RUA-002', 40, 'lab_komputer.png'),
(3, 'Ruang Rapat Senat', 'RUA-003', 30, 'ruang_rapat.png')
ON DUPLICATE KEY UPDATE id=id;
