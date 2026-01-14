<?php
require_once 'includes/config.php';

// If already logged in, redirect based on role
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } elseif (isCashier()) {
        redirect('cashier/dashboard.php');
    } else {
        redirect('public/index.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi";
    } else {
        // Check in users table (admin/kasir)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login as admin/kasir
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_type'] = 'staff';
            
            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('cashier/dashboard.php');
            }
        } else {
            // Check in customers table
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $customer = $stmt->fetch();
            
            if ($customer && password_verify($password, $customer['password'])) {
                // Login as customer
                $_SESSION['user_id'] = $customer['id'];
                $_SESSION['username'] = $customer['username'];
                $_SESSION['email'] = $customer['email'];
                $_SESSION['phone'] = $customer['phone'];
                $_SESSION['role'] = 'customer';
                $_SESSION['user_type'] = 'customer';
                
                redirect('public/index.php');
            } else {
                $error = "Email atau password salah";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Zelvo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            font-size: 36px;
            color: #667eea;
            margin-bottom: 5px;
        }

        .logo p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .login-footer {
            margin-top: 20px;
            text-align: center;
        }

        .login-footer p {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        .divider {
            text-align: center;
            margin: 20px 0;
            color: #7f8c8d;
            font-size: 14px;
        }

        .btn-back {
            display: block;
            width: 100%;
            padding: 12px;
            background: #ecf0f1;
            color: #2c3e50;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-back:hover {
            background: #bdc3c7;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-box {
                padding: 30px 20px;
            }

            .logo h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <!-- Logo & Title -->
            <div class="logo">
                <h1>🛍️ ZELVO</h1>
                <p>Masuk ke Akun Anda</p>
            </div>
            
            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email atau Username</label>
                    <input type="text" 
                           id="email" 
                           name="email" 
                           placeholder="Masukkan email atau username"
                           required 
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           placeholder="Masukkan password"
                           required>
                </div>
                
                <button type="submit" class="btn-login">
                    🔐 Login Sekarang
                </button>
            </form>

            <div class="divider">atau</div>

            <!-- Register & Back Links -->
            <div class="login-footer">
                <p>Belum punya akun customer?</p>
                <a href="register.php">Daftar Sekarang</a>
                
                <a href="public/index.php" class="btn-back">
                    ← Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto-focus ke email
        document.getElementById('email').focus();

        // Prevent multiple submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const btn = document.querySelector('.btn-login');
            btn.disabled = true;
            btn.textContent = '⏳ Loading...';
        });
    </script>
</body>
</html>