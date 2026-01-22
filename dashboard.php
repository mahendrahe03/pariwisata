<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil data user dari session
$user_id = $_SESSION['user_id'] ?? 1;
$role = $_SESSION['role'] ?? 'user';
$username = $_SESSION['username'] ?? 'User';
$nama_lengkap = $_SESSION['nama_lengkap'] ?? $username;

// Inisialisasi data
$user_data = null;
$paket_result = null;
$total_users = 0;
$total_reservasi = 0;
$total_destinasi = 0;

// Coba koneksi database jika ada
try {
    include 'config/db.php';
    
    if (isset($conn) && !$conn->connect_error) {
        // Ambil data user yang login
        $user_query = $conn->prepare("SELECT * FROM users WHERE id = ?");
        if ($user_query) {
            $user_query->bind_param("i", $user_id);
            $user_query->execute();
            $result = $user_query->get_result();
            if ($result->num_rows > 0) {
                $user_data = $result->fetch_assoc();
                $nama_lengkap = $user_data['nama_lengkap'] ?? $nama_lengkap;
            }
            $user_query->close();
        }
        
        // Ambil data paket wisata
        $paket_result = $conn->query("SELECT * FROM paket_wisata WHERE status = 'aktif' LIMIT 6");
        
        // Hitung statistik untuk admin
        if ($role === 'admin') {
            $users_count = $conn->query("SELECT COUNT(*) as count FROM users");
            if ($users_count) {
                $row = $users_count->fetch_assoc();
                $total_users = $row['count'];
            }
            
            $reservasi_count = $conn->query("SELECT COUNT(*) as count FROM reservasi");
            if ($reservasi_count) {
                $row = $reservasi_count->fetch_assoc();
                $total_reservasi = $row['count'];
            }
            
            $destinasi_count = $conn->query("SELECT COUNT(*) as count FROM destinasi");
            if ($destinasi_count) {
                $row = $destinasi_count->fetch_assoc();
                $total_destinasi = $row['count'];
            }
        }
    }
} catch (Exception $e) {
    // Database tidak tersedia, gunakan data dari session
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Pariwisata Indonesia</title>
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

        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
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
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            text-align: center;
        }

        .sidebar-logo i {
            font-size: 32px;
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

        .sidebar-nav a i {
            font-size: 18px;
            width: 25px;
            text-align: center;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .sidebar-footer {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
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

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-title h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-title h1 i {
            color: #667eea;
            font-size: 38px;
        }

        .header-title p {
            color: #999;
            font-size: 14px;
        }

        .header-user {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 10px 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 10px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
        }

        .user-info h3 {
            color: #333;
            font-size: 15px;
            margin-bottom: 3px;
        }

        .user-info p {
            color: #999;
            font-size: 12px;
        }

        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid #667eea;
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .card.admin {
            border-left-color: #ff9800;
        }

        .card.packages {
            border-left-color: #4caf50;
        }

        .card.bookings {
            border-left-color: #2196f3;
        }

        .card::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 50%;
        }

        .card-icon {
            font-size: 48px;
            margin-bottom: 15px;
            display: inline-block;
            width: 70px;
            height: 70px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
        }

        .card.admin .card-icon {
            background: rgba(255, 152, 0, 0.1);
            color: #ff9800;
        }

        .card.packages .card-icon {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
        }

        .card.bookings .card-icon {
            background: rgba(33, 150, 243, 0.1);
            color: #2196f3;
        }

        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .card-value {
            font-size: 36px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 10px;
        }

        .card.admin .card-value {
            color: #ff9800;
        }

        .card.packages .card-value {
            color: #4caf50;
        }

        .card.bookings .card-value {
            color: #2196f3;
        }

        .card-subtitle {
            font-size: 13px;
            color: #999;
        }

        /* Packages Section */
        .packages-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: #667eea;
            font-size: 28px;
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .package-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            overflow: hidden;
            color: white;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            height: 380px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .package-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
        }

        .package-image {
            width: 100%;
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .package-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.3) 100%);
        }

        .package-card-content {
            padding: 20px;
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .package-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .package-desc {
            font-size: 13px;
            opacity: 0.85;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .package-info {
            font-size: 12px;
            opacity: 0.8;
            margin-bottom: 15px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .package-info i {
            margin-right: 4px;
        }

        .package-price {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .package-btn {
            width: 100%;
            padding: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .package-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: white;
            transform: translateY(-2px);
        }

        /* No Packages */
        .no-packages {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-packages i {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
            display: block;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
        }

        .welcome-banner h2 {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .welcome-banner p {
            font-size: 16px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .welcome-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px;
            }

            .sidebar-logo {
                flex-direction: column;
                font-size: 20px;
                margin-bottom: 20px;
            }

            .sidebar-nav a span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
                padding: 20px;
            }

            .header {
                flex-direction: column;
                padding: 20px;
            }

            .header-title h1 {
                font-size: 24px;
            }

            .cards-grid {
                grid-template-columns: 1fr;
            }

            .packages-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-logo">
                <i class="fas fa-globe"></i>
                <div>Pariwisata</div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <?php if ($role === 'admin'): ?>
                <a href="#users">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
                <a href="#destinasi">
                    <i class="fas fa-map-pin"></i>
                    <span>Destinasi</span>
                </a>
                <a href="paket-wisata.php">
                    <i class="fas fa-box"></i>
                    <span>Paket Wisata</span>
                </a>
                <a href="#reservasi">
                    <i class="fas fa-calendar"></i>
                    <span>Reservasi</span>
                </a>
                <?php else: ?>
                <a href="paket-wisata.php">
                    <i class="fas fa-suitcase-rolling"></i>
                    <span>Paket Wisata</span>
                </a>
                <a href="#bookings">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Pemesanan Saya</span>
                </a>
                <?php endif; ?>
                <a href="#profile">
                    <i class="fas fa-user"></i>
                    <span>Profil</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-title">
                    <h1>
                        <i class="fas fa-chart-line"></i>
                        Dashboard
                    </h1>
                    <p><?php echo date('l, d F Y'); ?></p>
                </div>
                <div class="header-user">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($nama_lengkap ?? 'U', 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <h3><?php echo htmlspecialchars($nama_lengkap); ?></h3>
                        <p><?php echo ucfirst($role); ?> • Pariwisata</p>
                    </div>
                </div>
            </div>

            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-icon">🌴</div>
                <h2>Selamat Datang di Pariwisata Indonesia!</h2>
                <p>Jelajahi keindahan alam nusantara dan temukan destinasi wisata impian Anda</p>
            </div>

            <!-- Stats Cards -->
            <?php if ($role === 'admin'): ?>
            <div class="cards-grid">
                <div class="card admin">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-title">Total Users</div>
                    <div class="card-value"><?php echo $total_users; ?></div>
                    <div class="card-subtitle">Registered users</div>
                </div>

                <div class="card packages">
                    <div class="card-icon">
                        <i class="fas fa-suitcase"></i>
                    </div>
                    <div class="card-title">Total Destinasi</div>
                    <div class="card-value"><?php echo $total_destinasi; ?></div>
                    <div class="card-subtitle">Wisata tersedia</div>
                </div>

                <div class="card bookings">
                    <div class="card-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="card-title">Total Reservasi</div>
                    <div class="card-value"><?php echo $total_reservasi; ?></div>
                    <div class="card-subtitle">Pemesanan aktif</div>
                </div>
            </div>
            <?php else: ?>
            <div class="cards-grid">
                <div class="card packages">
                    <div class="card-icon">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <div class="card-title">Destinasi Favorit</div>
                    <div class="card-value">12</div>
                    <div class="card-subtitle">Destinasi tersimpan</div>
                </div>

                <div class="card bookings">
                    <div class="card-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="card-title">Pemesanan Aktif</div>
                    <div class="card-value">3</div>
                    <div class="card-subtitle">Perjalanan terjadwal</div>
                </div>

                <div class="card admin">
                    <div class="card-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="card-title">Rating Saya</div>
                    <div class="card-value">4.5</div>
                    <div class="card-subtitle">Dari 5 bintang</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Packages Section -->
            <div class="packages-section">
                <div class="section-title">
                    <i class="fas fa-luggage"></i>
                    Paket Wisata Tersedia
                </div>

                <?php if ($paket_result && $paket_result->num_rows > 0): ?>
                    <div class="packages-grid">
                        <?php 
                        $package_images = [
                            'Petualangan Gunung Rinjani' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&h=300&fit=crop',
                            'Liburan Pantai Lombok' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&h=300&fit=crop',
                            'Jelajahi Candi Borobudur' => 'https://images.unsplash.com/photo-1548013146-72d4a25b88d3?w=400&h=300&fit=crop',
                            'Safari Komodo & Flores' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&h=300&fit=crop',
                            'Eksplorasi Raja Ampat' => 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=400&h=300&fit=crop',
                            'Petualangan Hutan Rimba Kalimantan' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=400&h=300&fit=crop',
                            'Wisata Budaya Bali Tradisional' => 'https://images.unsplash.com/photo-1553531889-e6cf89d45b5b?w=400&h=300&fit=crop',
                            'Petualangan Danau Toba & Pulau Samosir' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&h=300&fit=crop',
                            'Eksplorasi Belitung & Kepulauan Sekitarnya' => 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=400&h=300&fit=crop',
                            'Pendakian Puncak Semeru' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&h=300&fit=crop'
                        ];
                        
                        $package_colors = [
                            'Petualangan Gunung Rinjani' => '#FF6B6B',
                            'Liburan Pantai Lombok' => '#4ECDC4',
                            'Jelajahi Candi Borobudur' => '#F38181',
                            'Safari Komodo & Flores' => '#A8EDEA',
                            'Eksplorasi Raja Ampat' => '#FFD3B6',
                            'Petualangan Hutan Rimba Kalimantan' => '#95E1D3',
                            'Wisata Budaya Bali Tradisional' => '#AA96DA',
                            'Petualangan Danau Toba & Pulau Samosir' => '#FCBAD3',
                            'Eksplorasi Belitung & Kepulauan Sekitarnya' => '#A8D8EA',
                            'Pendakian Puncak Semeru' => '#FF9671'
                        ];
                        
                        while ($paket = $paket_result->fetch_assoc()): 
                            $img_url = $package_images[$paket['nama_paket']] ?? 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=400&h=300&fit=crop';
                            $color = $package_colors[$paket['nama_paket']] ?? '#667eea';
                        ?>
                            <div class="package-card">
                                <div class="package-image" style="background: linear-gradient(135deg, rgba(0,0,0,0.3), rgba(0,0,0,0.3)), url('<?php echo $img_url; ?>'); background-size: cover; background-position: center;">
                                </div>
                                <div class="package-card-content">
                                    <div class="package-name"><?php echo htmlspecialchars($paket['nama_paket']); ?></div>
                                    <div class="package-desc"><?php echo substr(htmlspecialchars($paket['deskripsi']), 0, 80) . '...'; ?></div>
                                    <div class="package-info">
                                        <span><i class="fas fa-calendar"></i> <?php echo $paket['durasi_hari']; ?> Hari</span>
                                        <span><i class="fas fa-users"></i> <?php echo $paket['kapasitas']; ?> Orang</span>
                                    </div>
                                    <div class="package-price">Rp<?php echo number_format($paket['harga_per_orang'], 0, ',', '.'); ?></div>
                                    <a href="pesanan-saya.php?paket_id=<?php echo $paket['id']; ?>" class="package-btn">Pesan Sekarang</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-packages">
                        <i class="fas fa-inbox"></i>
                        <h3>Belum ada paket wisata</h3>
                        <p>Paket wisata akan ditampilkan di sini</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>