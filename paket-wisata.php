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
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ambil semua paket wisata
$paket_wisata = [];
$result = $conn->query("SELECT * FROM paket_wisata WHERE status = 'aktif' ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $paket_wisata[] = $row;
    }
}
$conn->close();

// Map gambar untuk setiap paket
$package_images = [
    'Petualangan Gunung Rinjani' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=500&fit=crop',
    'Liburan Pantai Lombok' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&h=500&fit=crop',
    'Jelajahi Candi Borobudur' => 'https://images.unsplash.com/photo-1464207687429-7505649dae38?w=800&h=500&fit=crop',
    'Safari Komodo & Flores' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=500&fit=crop',
    'Eksplorasi Raja Ampat' => 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&h=500&fit=crop',
    'Petualangan Hutan Rimba Kalimantan' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800&h=500&fit=crop',
    'Wisata Budaya Bali Tradisional' => 'https://images.unsplash.com/photo-1537202183459-637cc62f96e0?w=800&h=500&fit=crop',
    'Petualangan Danau Toba & Pulau Samosir' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=500&fit=crop',
    'Eksplorasi Belitung & Kepulauan Sekitarnya' => 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&h=500&fit=crop',
    'Pendakian Puncak Semeru' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=500&fit=crop'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Wisata - Pariwisata Indonesia</title>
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

        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .package-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 5px solid #667eea;
        }

        .package-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .package-image {
            width: 100%;
            height: 220px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            object-fit: cover;
            background-size: cover;
            background-position: center;
        }

        .package-content {
            padding: 25px;
        }

        .package-name {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .package-description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .package-info {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            font-weight: 600;
            color: #667eea;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 5px;
            display: block;
        }

        .info-value {
            font-size: 16px;
            font-weight: 700;
            color: #333;
        }

        .package-price {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 15px;
        }

        .package-price small {
            font-size: 12px;
            color: #999;
            font-weight: 500;
        }

        .package-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .btn {
            padding: 12px 15px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-detail {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-detail:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-book {
            background: #f0f0f0;
            color: #333;
            border: 2px solid #667eea;
        }

        .btn-book:hover {
            background: #667eea;
            color: white;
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

            .filter-section {
                grid-template-columns: 1fr;
            }

            .packages-grid {
                grid-template-columns: 1fr;
            }

            .package-buttons {
                grid-template-columns: 1fr;
            }

            .package-info {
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
            <?php if ($role === 'admin'): ?>
                <a href="#">👥 Kelola User</a>
                <a href="#">🗺️ Destinasi</a>
                <a href="paket-wisata.php" class="active">📋 Paket Wisata</a>
                <a href="#">💳 Reservasi</a>
                <a href="#">⭐ Review</a>
                <a href="#">⚙️ Pengaturan</a>
            <?php else: ?>
                <a href="#">🗺️ Destinasi</a>
                <a href="paket-wisata.php" class="active">📋 Paket Wisata</a>
                <a href="pesanan-saya.php">💳 Pesanan Saya</a>
                <a href="#">⭐ Review Saya</a>
                <a href="#">👤 Profil</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">🚪 Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1>📋 Paket Wisata</h1>
            <p>Jelajahi berbagai paket wisata menarik ke destinasi impian Anda</p>
        </div>

        <!-- Filter -->
        <div class="filter-section">
            <div class="filter-group">
                <label for="searchInput">Cari Paket</label>
                <input type="text" id="searchInput" placeholder="Nama paket...">
            </div>
            <div class="filter-group">
                <label for="durationFilter">Durasi</label>
                <select id="durationFilter">
                    <option value="">Semua Durasi</option>
                    <option value="1">1 Hari</option>
                    <option value="2">2 Hari</option>
                    <option value="3">3 Hari</option>
                    <option value="4">4 Hari</option>
                    <option value="5">5+ Hari</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="priceFilter">Harga Maksimal</label>
                <input type="number" id="priceFilter" placeholder="Rp...">
            </div>
        </div>

        <!-- Packages Grid -->
        <div class="packages-grid" id="packagesGrid">
            <?php if (count($paket_wisata) > 0): ?>
                <?php foreach ($paket_wisata as $paket): ?>
                    <?php
                    $img_url = $package_images[$paket['nama_paket']] ?? 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=800&h=500&fit=crop';
                    ?>
                    <div class="package-card" data-duration="<?php echo $paket['durasi_hari']; ?>" data-price="<?php echo $paket['harga_per_orang']; ?>" data-name="<?php echo strtolower($paket['nama_paket']); ?>">
                        <img src="<?php echo $img_url; ?>" alt="<?php echo htmlspecialchars($paket['nama_paket']); ?>" class="package-image">
                        
                        <div class="package-content">
                            <div class="package-name">
                                📍 <?php echo htmlspecialchars($paket['nama_paket']); ?>
                            </div>
                            
                            <div class="package-description">
                                <?php echo htmlspecialchars($paket['deskripsi']); ?>
                            </div>
                            
                            <div class="package-info">
                                <div class="info-item">
                                    <span class="info-label">📅 Durasi</span>
                                    <span class="info-value"><?php echo $paket['durasi_hari']; ?> hari</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">👥 Kapasitas</span>
                                    <span class="info-value"><?php echo $paket['kapasitas']; ?> orang</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">✨ Rating</span>
                                    <span class="info-value">⭐ 4.8</span>
                                </div>
                            </div>
                            
                            <div class="package-price">
                                Rp<?php echo number_format($paket['harga_per_orang'], 0, ',', '.'); ?>
                                <small>per orang</small>
                            </div>
                            
                            <div class="package-buttons">
                                <a href="pesanan-saya.php?paket_id=<?php echo $paket['id']; ?>" class="btn btn-book">
                                    <i class="fas fa-calendar-check"></i> Pesan
                                </a>
                                <button class="btn btn-detail" onclick="alert('Detail produk sedang dikembangkan')">
                                    <i class="fas fa-eye"></i> Detail
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1;">
                    <div class="empty-state">
                        <i class="fas fa-box"></i>
                        <h2>Belum ada paket wisata</h2>
                        <p>Paket wisata akan segera ditambahkan</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById('searchInput');
        const durationFilter = document.getElementById('durationFilter');
        const priceFilter = document.getElementById('priceFilter');
        const cards = document.querySelectorAll('.package-card');

        function filterPackages() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedDuration = durationFilter.value;
            const maxPrice = priceFilter.value ? parseInt(priceFilter.value) : Infinity;

            cards.forEach(card => {
                const name = card.dataset.name;
                const duration = card.dataset.duration;
                const price = parseInt(card.dataset.price);

                const matchesSearch = name.includes(searchTerm);
                const matchesDuration = !selectedDuration || duration === selectedDuration;
                const matchesPrice = price <= maxPrice;

                if (matchesSearch && matchesDuration && matchesPrice) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        searchInput.addEventListener('input', filterPackages);
        durationFilter.addEventListener('change', filterPackages);
        priceFilter.addEventListener('input', filterPackages);
    </script>
</body>
</html>
