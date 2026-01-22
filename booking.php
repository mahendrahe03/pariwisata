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

if (!$conn->connect_error) {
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
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Saya - Pariwisata Indonesia</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            font-size: 32px;
            color: #333;
        }

        .page-header p {
            color: #999;
            font-size: 14px;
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

        .reservasi-footer {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
        }

        .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-cancel {
            background: #f0f0f0;
            color: #333;
            border: 2px solid #e0e0e0;
        }

        .btn-cancel:hover {
            background: #e0e0e0;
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
            margin-bottom: 20px;
        }

        .empty-state a {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .empty-state a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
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

            .reservasi-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                text-align: center;
            }

            .reservasi-footer {
                flex-direction: column;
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
            <div>
                <h1>💳 Pemesanan Saya</h1>
                <p>Daftar semua pemesanan paket wisata Anda</p>
            </div>
        </div>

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
                                <span class="detail-label">No. Pemesanan:</span>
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
                            <div class="detail-item">
                                <span class="detail-label">Tanggal Pemesanan:</span>
                                <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($res['tanggal_pemesanan'])); ?></span>
                            </div>
                        </div>

                        <div class="reservasi-footer">
                            <button class="btn btn-view" onclick="alert('Detail pemesanan sedang dikembangkan')">
                                <i class="fas fa-eye"></i> Lihat Detail
                            </button>
                            <?php if ($res['status'] === 'pending'): ?>
                                <button class="btn btn-cancel" onclick="if(confirm('Yakin ingin membatalkan pemesanan?')) alert('Pembatalan sedang dikembangkan')">
                                    <i class="fas fa-times"></i> Batalkan
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>Belum ada pemesanan</h2>
                <p>Anda belum melakukan pemesanan paket wisata apapun</p>
                <a href="#">🎫 Lihat Paket Wisata</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
