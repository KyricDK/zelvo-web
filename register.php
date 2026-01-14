<?php
require_once 'includes/config.php';

// If already logged in, redirect
if (isLoggedIn()) {
    redirect('public/index.php');
}

$error = '';
$step = isset($_POST['step']) ? (int)$_POST['step'] : 1;

// Step 1: Email & Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter";
    } elseif ($password !== $confirm_password) {
        $error = "Password tidak cocok";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM customers WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()['total'] > 0) {
            $error = "Email sudah terdaftar";
        } else {
            // Store in session for step 2
            $_SESSION['register_email'] = $email;
            $_SESSION['register_password'] = password_hash($password, PASSWORD_DEFAULT);
            $step = 2;
        }
    }
}

// Step 2: Username & Phone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2 && isset($_POST['complete_register'])) {
    $username = sanitize($_POST['username']);
    $phone = sanitize($_POST['phone']);
    
    if (empty($username) || empty($phone)) {
        $error = "Username dan nomor HP wajib diisi";
        $step = 2;
    } elseif (strlen($username) < 4) {
        $error = "Username minimal 4 karakter";
        $step = 2;
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM customers WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if ($stmt->fetch()['total'] > 0) {
            $error = "Username sudah digunakan";
            $step = 2;
        } else {
            try {
                // Insert customer
                $stmt = $pdo->prepare("
                    INSERT INTO customers (username, email, password, phone)
                    VALUES (:username, :email, :password, :phone)
                ");
                $stmt->execute([
                    ':username' => $username,
                    ':email' => $_SESSION['register_email'],
                    ':password' => $_SESSION['register_password'],
                    ':phone' => $phone
                ]);
                
                // Auto login
                $customer_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $customer_id;
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $_SESSION['register_email'];
                $_SESSION['phone'] = $phone;
                $_SESSION['role'] = 'customer';
                $_SESSION['user_type'] = 'customer';
                
                // Clear register session
                unset($_SESSION['register_email']);
                unset($_SESSION['register_password']);
                
                $_SESSION['success'] = "Akun berhasil dibuat! Selamat berbelanja 🎉";
                redirect('public/index.php');
            } catch (Exception $e) {
                $error = "Terjadi kesalahan: " . $e->getMessage();
                $step = 2;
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
    <title>Daftar Akun - Zelvo</title>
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

        .register-container {
            width: 100%;
            max-width: 420px;
        }

        .register-box {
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

        .steps {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #7f8c8d;
        }

        .step.active {
            background: #667eea;
            color: white;
        }

        .step.completed {
            background: #2ecc71;
            color: white;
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

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #7f8c8d;
            font-size: 12px;
        }

        .btn-register {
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

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .register-footer {
            margin-top: 20px;
            text-align: center;
        }

        .register-footer p {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .register-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .register-box {
                padding: 30px 20px;
            }

            .logo h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <!-- Logo & Title -->
            <div class="logo">
                <h1>🛍️ ZELVO</h1>
                <p><?= $step === 1 ? 'Buat Akun Baru' : 'Lengkapi Data Anda' ?></p>
            </div>

            <!-- Steps Indicator -->
            <div class="steps">
                <div class="step <?= $step >= 1 ? 'active' : '' ?>">1</div>
                <div class="step <?= $step >= 2 ? 'active' : '' ?>">2</div>
            </div>
            
            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <!-- Step 1: Email & Password -->
            <?php if ($step === 1): ?>
            <form method="POST" action="">
                <input type="hidden" name="step" value="1">
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           placeholder="contoh@email.com"
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                           required 
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           placeholder="Minimal 6 karakter"
                           required>
                    <small>Minimal 6 karakter</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password *</label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           placeholder="Ketik ulang password"
                           required>
                </div>
                
                <button type="submit" class="btn-register">
                    Selanjutnya →
                </button>
            </form>
            <?php endif; ?>

            <!-- Step 2: Username & Phone -->
            <?php if ($step === 2): ?>
            <form method="POST" action="">
                <input type="hidden" name="step" value="2">
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           placeholder="Username unik untuk akun Anda"
                           value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                           required 
                           autofocus>
                    <small>Minimal 4 karakter, akan ditampilkan di website</small>
                </div>
                
                <div class="form-group">
                    <label for="phone">Nomor HP *</label>
                    <input type="tel" 
                           id="phone" 
                           name="phone" 
                           placeholder="08xxxxxxxxxx"
                           value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>"
                           required>
                </div>
                
                <button type="submit" name="complete_register" class="btn-register">
                    ✓ Buat Akun
                </button>
            </form>
            <?php endif; ?>

            <!-- Login Link -->
            <div class="register-footer">
                <p>Sudah punya akun?</p>
                <a href="login.php">Login Sekarang</a>
            </div>
        </div>
    </div>
</body>
</html>