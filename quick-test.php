<?php
/**
 * Quick Test Script
 * Test alur login ke dashboard
 */
session_start();

// Simulasi login dengan data test
if ($_GET['action'] === 'login') {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'testuser';
    $_SESSION['role'] = $_GET['role'] ?? 'user';
    $_SESSION['nama_lengkap'] = 'Test User';
    $_SESSION['login_time'] = date('Y-m-d H:i:s');
    
    // Redirect ke dashboard
    header("Location: dashboard.php");
    exit();
}

// Logout
if ($_GET['action'] === 'logout') {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Check status
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Test - Pariwisata</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            padding: 40px;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        .status {
            padding: 15px;
            background: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .status.error {
            background: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
        }
        .buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn {
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .info {
            background: #e7f3ff;
            border: 1px solid #2196f3;
            color: #1565c0;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 14px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Quick Login Test</h1>
        
        <?php if ($is_logged_in): ?>
            <div class="status">
                ✅ Anda sudah login sebagai: <strong><?php echo $_SESSION['nama_lengkap']; ?></strong><br>
                Role: <strong><?php echo $_SESSION['role']; ?></strong>
            </div>
            
            <div class="buttons">
                <a href="dashboard.php" class="btn btn-primary">📊 Go to Dashboard</a>
                <a href="?action=logout" class="btn btn-secondary">🚪 Logout</a>
            </div>
        <?php else: ?>
            <div class="status error">
                ❌ Anda belum login
            </div>
            
            <div class="info">
                Klik tombol di bawah untuk test login dengan role berbeda, maka akan otomatis redirect ke dashboard.
            </div>
            
            <div class="buttons">
                <a href="?action=login&role=user" class="btn btn-primary">👤 Test Login as User</a>
                <a href="?action=login&role=admin" class="btn btn-primary" style="background: #ff9800;">👨‍💼 Test Login as Admin</a>
                <a href="login.php" class="btn btn-secondary">🔐 Go to Login Page</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
