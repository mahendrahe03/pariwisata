# 🏔️ Aplikasi Pariwisata Indonesia

Aplikasi web untuk manajemen destinasi wisata, paket tour, dan reservasi dengan role-based access control (Admin & User).

## 🚀 Quick Start

### Prasyarat
- XAMPP sudah terinstall
- Apache & MySQL running

### Setup Cepat (3 Langkah)

#### 1️⃣ Buka Database Setup
```
http://localhost/pariwisata/setup-db.php
```
Halaman ini akan menunjukkan status setup database Anda.

#### 2️⃣ Jika Database Belum Ada - Import SQL
- Buka: `http://localhost/phpmyadmin`
- Buat database baru dengan nama: `pariwisata_db`
- Di database tersebut, klik tab "Import"
- Pilih file: `database.sql` dari project
- Klik "Go"
- Tunggu selesai ✓

#### 3️⃣ Login ke Aplikasi
```
http://localhost/pariwisata/login.php
```

---

## 👥 Akun Test Default

### Admin Account
```
Username: admin
Password: admin123
Role: Admin
```
**Akses:** Mengelola semua aspek aplikasi (user, destinasi, paket, reservasi, review)

### User Account 1
```
Username: user1
Password: user123
Role: User
```
**Akses:** Melihat paket wisata, membuat reservasi, menulis review

### User Account 2
```
Username: testuser
Password: test123
Role: User
```
**Akses:** Sama seperti User 1

---

## 📁 Struktur File

```
pariwisata/
├── index.php                 # Halaman awal (redirect ke login)
├── login.php                 # Halaman login dengan role selection
├── dashboard.php             # Dashboard untuk user & admin
├── logout.php                # Logout & destroy session
├── setup-db.php              # Database status checker (helper)
├── setup-password.php        # Password hash generator
├── database.sql              # SQL script untuk database
├── DATABASE_SETUP.md         # Dokumentasi database
├── INSTRUKSI_SETUP.txt       # Panduan setup lengkap
├── README.md                 # File ini
├── config/
│   └── db.php               # Konfigurasi koneksi MySQL
├── assets/
│   ├── css/
│   │   └── style.css        # Global styling
│   └── js/
│       └── (scripts akan ditambah kemudian)
└── (file lainnya akan ditambah)
```

---

## 🔐 Fitur Keamanan

- ✅ **Password Hashing**: Menggunakan bcrypt algorithm (cost 10)
- ✅ **Session Management**: Session-based authentication
- ✅ **Role-Based Access**: Admin & User roles berbeda
- ✅ **SQL Injection Prevention**: Menggunakan prepared statements
- ✅ **XSS Prevention**: Output sanitization dengan htmlspecialchars()

---

## 🛠️ Tools Helper

### 1. Database Setup Checker
```
http://localhost/pariwisata/setup-db.php
```
- Cek status database
- Cek status tabel
- Cek data test user
- Bantuan setup langkah demi langkah

### 2. Password Hash Generator
```
http://localhost/pariwisata/setup-password.php
```
- Generate hash password aman untuk user baru
- Copy ke clipboard
- Gunakan untuk INSERT user baru ke database

---

## 📊 Database Schema

### Tabel: `users`
| Field | Type | Keterangan |
|-------|------|-----------|
| id | INT | Primary Key |
| username | VARCHAR(50) | Unique, untuk login |
| email | VARCHAR(100) | Email pengguna |
| password | VARCHAR(255) | Hash bcrypt |
| role | ENUM('user','admin') | Peran pengguna |
| nama_lengkap | VARCHAR(100) | Nama lengkap |
| nomor_telepon | VARCHAR(15) | Kontak |
| alamat | TEXT | Alamat |
| kota | VARCHAR(50) | Kota |
| negara | VARCHAR(50) | Negara |
| foto_profil | VARCHAR(255) | Path foto |
| status | ENUM('aktif','nonaktif') | Status akun |
| dibuat_pada | TIMESTAMP | Waktu buat |
| diperbarui_pada | TIMESTAMP | Waktu update |

### Tabel: `destinasi`
| Field | Type | Keterangan |
|-------|------|-----------|
| id | INT | Primary Key |
| nama | VARCHAR(100) | Nama destinasi |
| deskripsi | LONGTEXT | Deskripsi |
| lokasi | VARCHAR(100) | Lokasi |
| provinsi | VARCHAR(50) | Provinsi |
| rating | DECIMAL(3,2) | Rating 0-5 |
| harga_tiket | INT | Harga tiket |
| jam_buka | VARCHAR(20) | Jam buka |
| jam_tutup | VARCHAR(20) | Jam tutup |
| status | ENUM('aktif','nonaktif') | Status |
| foto_utama | VARCHAR(255) | Foto |
| dibuat_pada | TIMESTAMP | Waktu buat |
| diperbarui_pada | TIMESTAMP | Waktu update |

### Tabel: `paket_wisata`
| Field | Type | Keterangan |
|-------|------|-----------|
| id | INT | Primary Key |
| nama_paket | VARCHAR(100) | Nama paket |
| deskripsi | LONGTEXT | Deskripsi |
| durasi_hari | INT | Durasi (hari) |
| harga_per_orang | INT | Harga per peserta |
| kapasitas | INT | Maks peserta |
| destinasi_ids | VARCHAR(255) | ID destinasi |
| fasilitas | TEXT | Fasilitas |
| status | ENUM('aktif','nonaktif') | Status |
| dibuat_pada | TIMESTAMP | Waktu buat |
| diperbarui_pada | TIMESTAMP | Waktu update |

### Tabel: `reservasi`
| Field | Type | Keterangan |
|-------|------|-----------|
| id | INT | Primary Key |
| user_id | INT | FK → users |
| paket_id | INT | FK → paket_wisata |
| tanggal_mulai | DATE | Tgl mulai |
| tanggal_selesai | DATE | Tgl selesai |
| jumlah_peserta | INT | Jumlah peserta |
| total_harga | INT | Total bayar |
| status | ENUM | pending/dikonfirmasi/selesai/dibatalkan |
| catatan | TEXT | Catatan |
| dibuat_pada | TIMESTAMP | Waktu buat |
| diperbarui_pada | TIMESTAMP | Waktu update |

### Tabel: `review`
| Field | Type | Keterangan |
|-------|------|-----------|
| id | INT | Primary Key |
| user_id | INT | FK → users |
| paket_id | INT | FK → paket_wisata |
| rating | INT | Rating 1-5 |
| komentar | TEXT | Komentar |
| dibuat_pada | TIMESTAMP | Waktu buat |

---

## ⚙️ Konfigurasi

### File: `config/db.php`
```php
<?php
$host = 'localhost';      // Host MySQL
$user = 'root';           // Username MySQL
$pass = '';               // Password MySQL (kosong = no password)
$dbname = 'pariwisata_db';// Nama database

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>
```

**Jika MySQL Anda memiliki password:**
```php
$pass = 'your_mysql_password'; // Ubah ini
```

---

## 🔍 Troubleshooting

### ❌ Error: "Koneksi gagal: Unknown database 'pariwisata_db'"
**Solusi:**
1. Buka `http://localhost/pariwisata/setup-db.php`
2. Ikuti instruksi untuk import database.sql
3. Atau gunakan phpMyAdmin untuk buat database

### ❌ Error: "Access denied for user 'root'@'localhost'"
**Solusi:**
1. Periksa MySQL user/password di XAMPP
2. Edit `config/db.php`
3. Sesuaikan `$user` dan `$pass` dengan konfigurasi Anda

### ❌ Error: "Headers already sent"
**Solusi:**
1. Pastikan tidak ada whitespace sebelum `<?php`
2. Simpan file dengan encoding UTF-8 (tanpa BOM)
3. Gunakan editor seperti VS Code atau Notepad++

### ❌ Halaman Putih/Tidak Ada Konten
**Solusi:**
1. Buka browser console (F12)
2. Periksa error message
3. Periksa XAMPP error logs di `/xampp/apache/logs/error.log`

---

## 📝 Menambah User Baru

### Cara 1: Menggunakan Password Generator (Recommended)
1. Buka: `http://localhost/pariwisata/setup-password.php`
2. Masukkan password yang ingin dibuat
3. Klik "Generate Hash"
4. Copy hash password
5. Jalankan query SQL:

```sql
INSERT INTO users (username, email, password, role, nama_lengkap, status) 
VALUES (
    'username_baru',
    'email@example.com',
    '[PASTE_HASH_HERE]',
    'user',
    'Nama Lengkap',
    'aktif'
);
```

### Cara 2: Langsung via PHP
```php
<?php
$password = "password_anda";
$hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
echo $hashed; // Copy hasil ini
?>
```

---

## 🎨 Desain & UI

- **Responsive Design**: Mobile, Tablet, Desktop
- **Modern UI**: Gradient colors, smooth animations
- **Accessibility**: Semantic HTML, proper labels
- **Icons**: Emoji dan custom icons
- **Color Scheme**: Purple gradient (#667eea - #764ba2)

---

## 📈 Fitur yang Akan Datang

- [ ] Admin Panel - Kelola Users
- [ ] Admin Panel - Kelola Destinasi
- [ ] Admin Panel - Kelola Paket Wisata
- [ ] Admin Panel - Kelola Reservasi
- [ ] User Profile - Edit Profil
- [ ] Booking System - Reservasi Online
- [ ] Payment Gateway Integration
- [ ] Email Verification
- [ ] Reset Password
- [ ] Advanced Analytics

---

## 📞 Support & Documentation

- **Database Setup**: Baca `DATABASE_SETUP.md`
- **Instruksi Setup**: Baca `INSTRUKSI_SETUP.txt`
- **Database Checker**: Akses `http://localhost/pariwisata/setup-db.php`
- **Password Generator**: Akses `http://localhost/pariwisata/setup-password.php`

---

## 📄 Lisensi

Dibuat: January 18, 2026
Version: 1.0
Author: Development Team

---

## 🎯 Mulai Sekarang!

```
http://localhost/pariwisata/login.php
```

**Username**: admin  
**Password**: admin123  
**Role**: Admin

Atau gunakan akun user untuk testing fitur pengguna biasa.

---

**Happy Coding! 🚀**
