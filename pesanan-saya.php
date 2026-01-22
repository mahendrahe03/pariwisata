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

// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'pariwisata_db');
$reservasi_list = [];
$paket_for_booking = null;
$paket_id = isset($_GET['paket_id']) ? intval($_GET['paket_id']) : 0;

if (!$conn->connect_error) {
    // Ambil data paket jika ada parameter paket_id (untuk pemesanan baru)
    if ($paket_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM paket_wisata WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $paket_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $paket_for_booking = $result->fetch_assoc();
            }
            $stmt->close();
        }
    }

    // Ambil semua pemesanan user
    $stmt = $conn->prepare("SELECT r.*, p.nama_paket, p.durasi_hari FROM reservasi r 
                            LEFT JOIN paket_wisata p ON r.paket_id = p.id 
                            WHERE r.user_id = ? 
                            ORDER BY r.tanggal_pemesanan DESC");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $reservasi_list[] = $row;
        }
        $stmt->close();
    }
}

// Proses form pemesanan
$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $paket_for_booking) {
    $nama_pemesan = trim($_POST['nama_pemesan'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $jumlah_peserta = intval($_POST['jumlah_peserta'] ?? 0);
    $tanggal_keberangkatan = trim($_POST['tanggal_keberangkatan'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if ($nama_pemesan && $email && $telepon && $jumlah_peserta > 0 && $tanggal_keberangkatan) {
        $total_harga = $jumlah_peserta * $paket_for_booking['harga_per_orang'];
        
        $insert = $conn->prepare("INSERT INTO reservasi (user_id, paket_id, nama_pemesan, email, telepon, jumlah_peserta, tanggal_keberangkatan, total_harga, status, catatan, tanggal_pemesanan) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        if ($insert) {
            $status = 'pending';
            $insert->bind_param("iisssiiiss", $user_id, $paket_id, $nama_pemesan, $email, $telepon, $jumlah_peserta, $tanggal_keberangkatan, $total_harga, $status, $catatan);
            
            if ($insert->execute()) {
                $pesan_sukses = "Pemesanan berhasil dibuat! Nomor pemesanan: " . $insert->insert_id;
                $paket_for_booking = null; // Reset form
                
                // Refresh daftar pemesanan
                $stmt = $conn->prepare("SELECT r.*, p.nama_paket, p.durasi_hari FROM reservasi r 
                                        LEFT JOIN paket_wisata p ON r.paket_id = p.id 
                                        WHERE r.user_id = ? 
                                        ORDER BY r.tanggal_pemesanan DESC");
                if ($stmt) {
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $reservasi_list = [];
                    while ($row = $result->fetch_assoc()) {
                        $reservasi_list[] = $row;
                    }
                    $stmt->close();
                }
            } else {
                $pesan_error = "Gagal menyimpan pemesanan: " . $insert->error;
            }
            $insert->close();
        }
    } else {
        $pesan_error = "Semua field harus diisi!";
    }
}

if ($conn->connect_error === false) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Pariwisata Indonesia</title>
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

        .tabs {
            display: flex;
            gap: 0;
            margin-bottom: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .tab-btn {
            flex: 1;
            padding: 15px 20px;
            background: white;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            color: #999;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
            background: #f5f7fa;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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

        .reservasi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .reservasi-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid #667eea;
        }

        .reservasi-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .reservasi-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .reservasi-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .reservasi-details {
            margin: 15px 0;
            padding: 15px;
            background: #f5f7fa;
            border-radius: 8px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-label {
            color: #666;
            font-weight: 500;
        }

        .detail-value {
            color: #333;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .empty-state i {
            font-size: 64px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .empty-state h2 {
            color: #999;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #bbb;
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

            .form-row {
                grid-template-columns: 1fr;
            }

            .reservasi-grid {
                grid-template-columns: 1fr;
            }

            .tabs {
                flex-wrap: wrap;
            }

            .tab-btn {
                flex: 0 1 50%;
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
            <a href="pesanan-saya.php" class="active">💳 Pesanan Saya</a>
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
            <h1>💳 Pesanan Saya</h1>
            <p>Kelola semua pemesanan paket wisata Anda</p>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn <?php echo $paket_for_booking ? 'active' : ''; ?>" onclick="showTab('booking')">
                📝 Pemesanan Baru
            </button>
            <button class="tab-btn <?php echo !$paket_for_booking ? 'active' : ''; ?>" onclick="showTab('list')">
                📋 Daftar Pesanan (<?php echo count($reservasi_list); ?>)
            </button>
        </div>

        <!-- Tab Booking -->
        <div class="tab-content booking-tab <?php echo $paket_for_booking ? 'active' : ''; ?>" id="booking">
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

            <?php if ($paket_for_booking): ?>
                <div class="booking-form">
                    <form method="POST">
                        <!-- Informasi Paket -->
                        <div class="form-section">
                            <h3>📍 Paket Wisata</h3>
                            <div class="package-info">
                                <div class="package-name"><?php echo htmlspecialchars($paket_for_booking['nama_paket']); ?></div>
                                <div class="package-detail">📅 Durasi: <?php echo $paket_for_booking['durasi_hari']; ?> hari</div>
                                <div class="package-detail">👥 Kapasitas: <?php echo $paket_for_booking['kapasitas']; ?> orang</div>
                                <div class="package-detail">💰 Harga: Rp<?php echo number_format($paket_for_booking['harga_per_orang'], 0, ',', '.'); ?> per orang</div>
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

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-check"></i> Konfirmasi Pemesanan
                            </button>
                            <a href="pesanan-saya.php" style="padding: 15px; background: #f0f0f0; color: #333; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h2>Tidak ada pemesanan baru</h2>
                    <p>Silakan pilih paket wisata terlebih dahulu untuk membuat pemesanan</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab List -->
        <div class="tab-content list-tab <?php echo !$paket_for_booking ? 'active' : ''; ?>" id="list">
            <?php if (count($reservasi_list) > 0): ?>
                <div class="reservasi-grid">
                    <?php foreach ($reservasi_list as $res): ?>
                        <div class="reservasi-card">
                            <div class="reservasi-header">
                                <div class="reservasi-title">
                                    📍 <?php echo htmlspecialchars($res['nama_paket'] ?? 'Paket Tidak Tersedia'); ?>
                                </div>
                                <span class="status-badge status-<?php echo $res['status']; ?>">
                                    <?php echo $res['status']; ?>
                                </span>
                            </div>

                            <div class="reservasi-details">
                                <div class="detail-item">
                                    <span class="detail-label">No. Pesanan:</span>
                                    <span class="detail-value">#<?php echo $res['id']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Nama Pemesan:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($res['nama_pemesan']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Jumlah Peserta:</span>
                                    <span class="detail-value"><?php echo $res['jumlah_peserta']; ?> orang</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Tanggal Berangkat:</span>
                                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($res['tanggal_keberangkatan'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Total Harga:</span>
                                    <span class="detail-value">Rp<?php echo number_format($res['total_harga'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h2>Belum ada pesanan</h2>
                    <p>Anda belum melakukan pemesanan paket wisata apapun</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const hargaPerOrang = <?php echo $paket_for_booking ? $paket_for_booking['harga_per_orang'] : 0; ?>;

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            if (tabName === 'booking') {
                document.querySelector('.booking-tab').classList.add('active');
            } else if (tabName === 'list') {
                document.querySelector('.list-tab').classList.add('active');
            }

            // Activate button
            event.target.classList.add('active');
        }

        function updateTotal() {
            const jumlah = document.getElementById('jumlah_peserta').value || 1;
            const total = jumlah * hargaPerOrang;
        }

        // Set tanggal minimum ke hari ini
        const today = new Date().toISOString().split('T')[0];
        const dateInput = document.getElementById('tanggal_keberangkatan');
        if (dateInput) {
            dateInput.min = today;
        }
    </script>
</body>
</html>
