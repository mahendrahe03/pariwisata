<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? 1;
$username = $_SESSION['username'] ?? 'User';
$nama_lengkap = $_SESSION['nama_lengkap'] ?? $username;
$role = $_SESSION['role'] ?? 'user';

// Ambil ID paket dari parameter
$paket_id = isset($_GET['paket_id']) ? intval($_GET['paket_id']) : 0;
$paket = null;

// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'pariwisata_db');
if (!$conn->connect_error && $paket_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM paket_wisata WHERE id = ?");
    $stmt->bind_param("i", $paket_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $paket = $result->fetch_assoc();
    }
    $stmt->close();
}

// Proses form pemesanan
$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $paket) {
    $nama_pemesan = trim($_POST['nama_pemesan'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $jumlah_peserta = intval($_POST['jumlah_peserta'] ?? 0);
    $tanggal_keberangkatan = trim($_POST['tanggal_keberangkatan'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if ($nama_pemesan && $email && $telepon && $jumlah_peserta > 0 && $tanggal_keberangkatan) {
        $total_harga = $jumlah_peserta * $paket['harga_per_orang'];
        
        $insert = $conn->prepare("INSERT INTO reservasi (user_id, paket_id, nama_pemesan, email, telepon, jumlah_peserta, tanggal_keberangkatan, total_harga, status, catatan, tanggal_pemesanan) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        if ($insert) {
            $status = 'pending';
            $insert->bind_param("iisssiiiss", $user_id, $paket_id, $nama_pemesan, $email, $telepon, $jumlah_peserta, $tanggal_keberangkatan, $total_harga, $status, $catatan);
            
            if ($insert->execute()) {
                $pesan_sukses = "Pemesanan berhasil dibuat! Nomor pemesanan: " . $insert->insert_id;
            } else {
                $pesan_error = "Gagal menyimpan pemesanan: " . $insert->error;
            }
            $insert->close();
        }
    } else {
        $pesan_error = "Semua field harus diisi!";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Paket Wisata - Pariwisata Indonesia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
            z-index: 100;
        }

        .sidebar::-webkit-scrollbar {
            width: 8px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
        }

        .sidebar-logo {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 30px;
        }

        .sidebar-nav a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 14px 15px;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(5px);
        }

        .logout-btn {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: auto;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
        }

        .page-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .page-header h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #999;
            font-size: 14px;
        }

        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .booking-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .form-section {
            margin-bottom: 25px;
        }

        .form-section h3 {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f5c6cb;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .booking-summary {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            height: fit-content;
            position: sticky;
            top: 30px;
        }

        .summary-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .summary-item .label {
            color: #666;
            font-weight: 500;
        }

        .summary-item .value {
            color: #333;
            font-weight: 600;
        }

        .summary-divider {
            height: 1px;
            background: #f0f0f0;
            margin: 15px 0;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 15px;
            background: #f5f7fa;
            border-radius: 8px;
        }

        .summary-total .label {
            font-weight: 700;
            color: #333;
        }

        .summary-total .value {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }

        .package-info {
            background: #f5f7fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .package-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .package-detail {
            font-size: 13px;
            color: #666;
            margin: 4px 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px 10px;
            }

            .sidebar-logo {
                font-size: 20px;
                padding: 10px;
            }

            .sidebar-nav a span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
                padding: 20px;
            }

            .content-wrapper {
                grid-template-columns: 1fr;
            }

            .booking-summary {
                position: static;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo">🏔️ Pariwisata</div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="#">🗺️ Destinasi</a>
            <a href="#">📋 Paket Wisata</a>
            <a href="booking.php" class="active">💳 Pemesanan Saya</a>
            <a href="#">⭐ Review Saya</a>
            <a href="#">👤 Profil</a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">🚪 Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1>📝 Pesan Paket Wisata</h1>
            <p>Lengkapi form di bawah untuk melakukan pemesanan paket wisata pilihan Anda</p>
        </div>

        <div class="content-wrapper">
            <!-- Form Booking -->
            <div class="booking-form">
                <?php if ($pesan_sukses): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div><?php echo htmlspecialchars($pesan_sukses); ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($pesan_error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo htmlspecialchars($pesan_error); ?></div>
                    </div>
                <?php endif; ?>

                <?php if (!$paket): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>Paket wisata tidak ditemukan. <a href="paket-wisata.php">Kembali ke Daftar Paket</a></div>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <!-- Informasi Paket -->
                        <div class="form-section">
                            <h3>📍 Paket Wisata</h3>
                            <div class="package-info">
                                <div class="package-name"><?php echo htmlspecialchars($paket['nama_paket']); ?></div>
                                <div class="package-detail">📅 Durasi: <?php echo $paket['durasi_hari']; ?> hari</div>
                                <div class="package-detail">👥 Kapasitas: <?php echo $paket['kapasitas']; ?> orang</div>
                                <div class="package-detail">💰 Harga: Rp<?php echo number_format($paket['harga_per_orang'], 0, ',', '.'); ?> per orang</div>
                            </div>
                        </div>

                        <!-- Data Pemesan -->
                        <div class="form-section">
                            <h3>👤 Data Pemesan</h3>
                            
                            <div class="form-group">
                                <label for="nama_pemesan">Nama Pemesan *</label>
                                <input type="text" id="nama_pemesan" name="nama_pemesan" value="<?php echo htmlspecialchars($nama_lengkap); ?>" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email">Email *</label>
                                    <input type="email" id="email" name="email" required>
                                </div>
                                <div class="form-group">
                                    <label for="telepon">Nomor Telepon *</label>
                                    <input type="tel" id="telepon" name="telepon" placeholder="62812..." required>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Pemesanan -->
                        <div class="form-section">
                            <h3>📅 Detail Pemesanan</h3>
                            
                            <div class="form-group">
                                <label for="jumlah_peserta">Jumlah Peserta *</label>
                                <input type="number" id="jumlah_peserta" name="jumlah_peserta" min="1" value="1" required onchange="updateTotal()">
                            </div>

                            <div class="form-group">
                                <label for="tanggal_keberangkatan">Tanggal Keberangkatan *</label>
                                <input type="date" id="tanggal_keberangkatan" name="tanggal_keberangkatan" required>
                            </div>

                            <div class="form-group">
                                <label for="catatan">Catatan Khusus</label>
                                <textarea id="catatan" name="catatan" placeholder="Informasi tambahan atau permintaan khusus..."></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-check"></i> Konfirmasi Pemesanan
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Summary -->
            <?php if ($paket): ?>
            <div class="booking-summary">
                <div class="summary-title">📊 Ringkasan</div>
                
                <div class="package-info">
                    <div class="package-name"><?php echo htmlspecialchars($paket['nama_paket']); ?></div>
                    <div class="package-detail">Durasi: <?php echo $paket['durasi_hari']; ?> hari</div>
                </div>

                <div class="summary-item">
                    <span class="label">Harga Per Orang:</span>
                    <span class="value">Rp<?php echo number_format($paket['harga_per_orang'], 0, ',', '.'); ?></span>
                </div>

                <div class="summary-item">
                    <span class="label">Jumlah Peserta:</span>
                    <span class="value" id="jumlah-display">1</span>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span class="label">Total:</span>
                    <span class="value" id="total-display">Rp<?php echo number_format($paket['harga_per_orang'], 0, ',', '.'); ?></span>
                </div>

                <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 8px; font-size: 13px; color: #1565c0; border-left: 4px solid #2196f3;">
                    <i class="fas fa-info-circle"></i>
                    <strong style="display: block; margin-bottom: 5px;">Informasi Pembayaran</strong>
                    Pembayaran dapat dilakukan melalui transfer bank atau cicilan. Tim kami akan menghubungi Anda untuk mengkonfirmasi.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const hargaPerOrang = <?php echo $paket ? $paket['harga_per_orang'] : 0; ?>;
        
        function updateTotal() {
            const jumlah = document.getElementById('jumlah_peserta').value || 1;
            const total = jumlah * hargaPerOrang;
            
            document.getElementById('jumlah-display').textContent = jumlah;
            document.getElementById('total-display').textContent = 'Rp' + total.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Set tanggal minimum ke hari ini
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('tanggal_keberangkatan').min = today;
    </script>
</body>
</html>
