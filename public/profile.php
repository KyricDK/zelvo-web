<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isCustomer()) {
    $_SESSION['error'] = "Silakan login terlebih dahulu";
    redirect('../login.php');
}

$customer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = :id");
$stmt->execute([':id' => $customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $phone = sanitize($_POST['phone']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username wajib diisi";
    } elseif (strlen($username) < 4) {
        $errors[] = "Username minimal 4 karakter";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM customers WHERE username = :username AND id != :id");
        $stmt->execute([':username' => $username, ':id' => $customer_id]);
        if ($stmt->fetch()['total'] > 0) {
            $errors[] = "Username sudah digunakan";
        }
    }
    
    if (empty($phone)) {
        $errors[] = "Nomor telepon wajib diisi";
    }
    
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Password lama wajib diisi untuk mengubah password";
        } elseif (!password_verify($current_password, $customer['password'])) {
            $errors[] = "Password lama salah";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "Password baru minimal 6 karakter";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak cocok";
        }
    }
    
    if (empty($errors)) {
        try {
            if (!empty($new_password)) {
                $stmt = $pdo->prepare("UPDATE customers SET username = :username, phone = :phone, password = :password WHERE id = :id");
                $stmt->execute([
                    ':username' => $username,
                    ':phone' => $phone,
                    ':password' => password_hash($new_password, PASSWORD_DEFAULT),
                    ':id' => $customer_id
                ]);
            } else {
                $stmt = $pdo->prepare("UPDATE customers SET username = :username, phone = :phone WHERE id = :id");
                $stmt->execute([
                    ':username' => $username,
                    ':phone' => $phone,
                    ':id' => $customer_id
                ]);
            }
            
            $_SESSION['username'] = $username;
            $_SESSION['phone'] = $phone;
            $_SESSION['success'] = "Profil berhasil diperbarui!";
            redirect('profile.php');
            
        } catch (Exception $e) {
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-page { padding: 40px 0; min-height: 80vh; }
        .profile-container { max-width: 800px; margin: 0 auto; }
        .profile-card { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .profile-header { text-align: center; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 2px solid #f0f0f0; }
        .profile-avatar { width: 120px; height: 120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 48px; color: white; margin: 0 auto 20px; }
        .profile-header h1 { font-size: 28px; color: #2c3e50; margin-bottom: 5px; }
        .profile-header p { color: #7f8c8d; font-size: 14px; }
        .profile-section { margin-bottom: 30px; }
        .profile-section h2 { font-size: 20px; color: #2c3e50; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #667eea; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .info-item { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .info-label { font-size: 12px; color: #7f8c8d; margin-bottom: 5px; text-transform: uppercase; font-weight: 600; }
        .info-value { font-size: 16px; color: #2c3e50; font-weight: 500; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="profile-page">
        <div class="container">
            <div class="profile-container">
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">👤</div>
                        <h1><?= htmlspecialchars($customer['username']) ?></h1>
                        <p>Member sejak <?= date('d F Y', strtotime($customer['created_at'])) ?></p>
                    </div>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">✅ <?= $_SESSION['success'] ?><?php unset($_SESSION['success']); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?><p>⚠️ <?= $error ?></p><?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="profile-section">
                        <h2>📋 Informasi Akun</h2>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?= htmlspecialchars($customer['email']) ?></div>
                        </div>
                    </div>

                    <div class="profile-section">
                        <h2>✏️ Edit Profil</h2>
                        <form method="POST" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="username">Username *</label>
                                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($customer['username']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Nomor Telepon *</label>
                                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
                        </form>
                    </div>

                    <div class="profile-section">
                        <h2>🔒 Ubah Password</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="username" value="<?= htmlspecialchars($customer['username']) ?>">
                            <input type="hidden" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>">
                            <div class="form-group">
                                <label for="current_password">Password Lama</label>
                                <input type="password" id="current_password" name="current_password" placeholder="Masukkan password lama">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="new_password">Password Baru</label>
                                    <input type="password" id="new_password" name="new_password" placeholder="Minimal 6 karakter">
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">Konfirmasi Password Baru</label>
                                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ketik ulang password baru">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">🔑 Update Password</button>
                        </form>
                    </div>

                    <div style="text-align: center; margin-top: 30px;">
                        <a href="index.php" class="btn btn-secondary">← Kembali ke Home</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>