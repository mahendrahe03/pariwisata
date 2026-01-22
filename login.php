<?php
session_start();

$error_database = false;
$error_login = '';

try {
   
    $conn = @new mysqli("localhost", "root", "", "pariwisata_db");
    
    if ($conn->connect_error) {
        $error_database = true;
    }
} catch (Exception $e) {
    $error_database = true;
}

// Cek apakah ada error dari login sebelumnya
if (isset($_SESSION['login_error'])) {
    $error_login = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $role = isset($_POST['role']) ? $_POST['role'] : 'user';

    // Demo mode: Selalu berhasil login
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
    $_SESSION['nama_lengkap'] = $username;

    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Pesona Pariwisata</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0; padding: 0; box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            /* Background bertema pemandangan tropis */
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 40px;
            border-radius: 20px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            color: white;
            text-align: center;
        }

        .error-msg {
            background: rgba(255, 0, 0, 0.2);
            border: 1px solid #ff4d4d;
            color: #ffcccc;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header i { color: #00d2ff; margin-bottom: 10px; }
        .header h2 { font-size: 28px; margin-bottom: 5px; }
        .header p { font-size: 14px; opacity: 0.8; margin-bottom: 30px; }

        .input-box {
            position: relative;
            margin-bottom: 20px;
        }

        .input-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #00d2ff;
        }

        .input-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            color: white;
            outline: none;
            transition: 0.3s;
        }

        .input-box input:focus {
            border-color: #00d2ff;
            background: rgba(255,255,255,0.2);
        }

        .role-selection {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .role-selection label {
            flex: 1;
            cursor: pointer;
        }

        .role-selection input { display: none; }

        .role-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 10px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: 0.3s;
        }

        .role-btn i { margin-bottom: 5px; font-size: 18px; }

        input:checked + .role-btn {
            background: #00d2ff;
            color: #fff;
            box-shadow: 0 0 15px rgba(0, 210, 255, 0.4);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #00d2ff;
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-submit:hover {
            background: #0095b3;
            transform: translateY(-2px);
        }

        .copyright {
            margin-top: 30px;
            font-size: 11px;
            opacity: 0.5;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <?php if($error_database): ?>
        <div class="error-msg">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Database 'pariwisata_db' tidak ditemukan. Silakan buat database di phpMyAdmin.</span>
        </div>
        <?php endif; ?>

        <?php if(!empty($error_login)): ?>
        <div class="error-msg">
            <i class="fas fa-times-circle"></i>
            <span><?php echo htmlspecialchars($error_login); ?></span>
        </div>
        <?php endif; ?>

        <div class="header">
            <i class="fas fa-map-marked-alt fa-3x"></i>
            <h2>PARIWISATA</h2>
            <p>Jendela Keindahan Indonesia</p>
        </div>

        <form action="" method="POST">
            <div class="role-selection">
                <label>
                    <input type="radio" name="role" value="user" checked>
                    <div class="role-btn">
                        <i class="fas fa-user"></i>
                        <span>User</span>
                    </div>
                </label>
                <label>
                    <input type="radio" name="role" value="admin">
                    <div class="role-btn">
                        <i class="fas fa-user-shield"></i>
                        <span>Admin</span>
                    </div>
                </label>
            </div>

            <div class="input-box">
                <i class="fas fa-envelope"></i>
                <input type="text" name="username" placeholder="Username" required>
            </div>

            <div class="input-box">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="btn-submit">Login</button>
        </form>

        <div class="copyright">
            &copy; 2026 Digital Tourism Indonesia. All rights reserved.
        </div>
    </div>

</body>
</html>