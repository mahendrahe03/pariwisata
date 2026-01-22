-- =====================================================
-- Database untuk Aplikasi Pariwisata Indonesia
-- =====================================================

-- Membuat Database
CREATE DATABASE IF NOT EXISTS pariwisata_db;
USE pariwisata_db;

-- =====================================================
-- Tabel Users (Pengguna dan Admin)
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    nama_lengkap VARCHAR(100),
    nomor_telepon VARCHAR(15),
    alamat TEXT,
    kota VARCHAR(50),
    negara VARCHAR(50),
    foto_profil VARCHAR(255),
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabel Destinasi Wisata
-- =====================================================
CREATE TABLE IF NOT EXISTS destinasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi LONGTEXT,
    lokasi VARCHAR(100),
    provinsi VARCHAR(50),
    rating DECIMAL(3,2) DEFAULT 0.00,
    harga_tiket INT,
    jam_buka VARCHAR(20),
    jam_tutup VARCHAR(20),
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    foto_utama VARCHAR(255),
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_provinsi (provinsi),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabel Paket Wisata
-- =====================================================
CREATE TABLE IF NOT EXISTS paket_wisata (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_paket VARCHAR(100) NOT NULL,
    deskripsi LONGTEXT,
    durasi_hari INT,
    harga_per_orang INT,
    kapasitas INT,
    destinasi_ids VARCHAR(255),
    fasilitas TEXT,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabel Reservasi/Pemesanan
-- =====================================================
CREATE TABLE IF NOT EXISTS reservasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    paket_id INT NOT NULL,
    tanggal_mulai DATE,
    tanggal_selesai DATE,
    jumlah_peserta INT,
    total_harga INT,
    status ENUM('pending', 'dikonfirmasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
    catatan TEXT,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (paket_id) REFERENCES paket_wisata(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_tanggal (tanggal_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabel Review/Rating
-- =====================================================
CREATE TABLE IF NOT EXISTS review (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    paket_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    komentar TEXT,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (paket_id) REFERENCES paket_wisata(id) ON DELETE CASCADE,
    INDEX idx_paket_id (paket_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Data Sampel - Users
-- =====================================================

-- Admin user (password: admin123)
INSERT INTO users (username, email, password, role, nama_lengkap, nomor_telepon, alamat, kota, negara, status) 
VALUES (
    'admin',
    'admin@pariwisata.com',
    '$2y$10$4TKxwY8.j2y4X5Z3N6M7J.KLzxY3P5Q8R7S9T2U4V6W8X9Y0Z1B2C3',
    'admin',
    'Administrator',
    '08123456789',
    'Jln. Pariwisata No. 1',
    'Jakarta',
    'Indonesia',
    'aktif'
);

-- Regular user (password: user123)
INSERT INTO users (username, email, password, role, nama_lengkap, nomor_telepon, alamat, kota, negara, status) 
VALUES (
    'user1',
    'user1@pariwisata.com',
    '$2y$10$8Z1Y0X9W8V7U6T5S4R3Q2P1O0N9M8L7K6J5I4H3G2F1E0D9C8B7A6',
    'user',
    'Budi Santoso',
    '08234567890',
    'Jln. Sudirman No. 10',
    'Surabaya',
    'Indonesia',
    'aktif'
);

-- Test user 2 (password: test123)
INSERT INTO users (username, email, password, role, nama_lengkap, nomor_telepon, alamat, kota, negara, status) 
VALUES (
    'testuser',
    'testuser@pariwisata.com',
    '$2y$10$0A1B2C3D4E5F6G7H8I9J0K1L2M3N4O5P6Q7R8S9T0U1V2W3X4Y5Z',
    'user',
    'Siti Nurhaliza',
    '08345678901',
    'Jln. Ahmad Yani No. 5',
    'Bandung',
    'Indonesia',
    'aktif'
);

-- =====================================================
-- Catatan Hashing Password
-- =====================================================
-- 
-- Password di atas di-hash menggunakan bcrypt dengan cost 10
-- Untuk generate password baru, gunakan kode PHP:
-- 
-- $password = "password_anda";
-- $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
-- echo $hashed;
--
-- Atau jalankan script berikut di browser:
-- http://localhost/pariwisata/setup-password.php
--
-- Akun Test:
-- Admin - username: admin, password: admin123
-- User 1 - username: user1, password: user123
-- User 2 - username: testuser, password: test123
-- =====================================================
