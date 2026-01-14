<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

// Handle add employee
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_employee'])) {
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        $email = sanitize($_POST['email']);
        $full_name = sanitize($_POST['full_name']);
        $role = sanitize($_POST['role']);
        
        $errors = [];
        
        // Validation
        if (strlen($username) < 4) $errors[] = "Username minimal 4 karakter";
        if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email tidak valid";
        if (!in_array($role, ['admin', 'cashier'])) $errors[] = "Role tidak valid";
        
        // Check username exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if ($stmt->fetch()['total'] > 0) {
            $errors[] = "Username sudah digunakan";
        }
        
        if (empty($errors)) {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, email, full_name, role)
                    VALUES (:username, :password, :email, :full_name, :role)
                ");
                $stmt->execute([
                    ':username' => $username,
                    ':password' => $hashed_password,
                    ':email' => $email,
                    ':full_name' => $full_name,
                    ':role' => $role
                ]);
                $_SESSION['success'] = "Karyawan berhasil ditambahkan!";
                redirect('employees.php');
            } catch (Exception $e) {
                $errors[] = "Gagal menambah karyawan: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['update_employee'])) {
        $id = (int)$_POST['user_id'];
        $email = sanitize($_POST['email']);
        $full_name = sanitize($_POST['full_name']);
        $role = sanitize($_POST['role']);
        $password = $_POST['password'];
        
        try {
            if (!empty($password)) {
                // Update with new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET email = :email, full_name = :full_name, role = :role, password = :password
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':email' => $email,
                    ':full_name' => $full_name,
                    ':role' => $role,
                    ':password' => $hashed_password,
                    ':id' => $id
                ]);
            } else {
                // Update without password
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET email = :email, full_name = :full_name, role = :role
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':email' => $email,
                    ':full_name' => $full_name,
                    ':role' => $role,
                    ':id' => $id
                ]);
            }
            $_SESSION['success'] = "Data karyawan berhasil diupdate!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal update karyawan: " . $e->getMessage();
        }
        redirect('employees.php');
    }
    
    if (isset($_POST['delete_employee'])) {
        $id = (int)$_POST['user_id'];
        
        // Prevent deleting self
        if ($id == $_SESSION['user_id']) {
            $_SESSION['error'] = "Tidak dapat menghapus akun sendiri!";
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $_SESSION['success'] = "Karyawan berhasil dihapus!";
            } catch (Exception $e) {
                $_SESSION['error'] = "Gagal menghapus karyawan: " . $e->getMessage();
            }
        }
        redirect('employees.php');
    }
}

// Get all employees
$employees = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Karyawan - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Kelola Karyawan</h1>
                <button onclick="openAddModal()" class="btn btn-primary">+ Tambah Karyawan</button>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success'] ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= $_SESSION['error'] ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Employees Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><?= $emp['id'] ?></td>
                                <td><strong><?= htmlspecialchars($emp['username']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['full_name']) ?></td>
                                <td><?= htmlspecialchars($emp['email']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $emp['role'] == 'admin' ? 'danger' : 'info' ?>">
                                        <?= strtoupper($emp['role']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($emp['created_at'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick='openEditModal(<?= json_encode($emp) ?>)' 
                                                class="btn btn-sm btn-info"
                                                title="Edit">
                                            ✏️
                                        </button>
                                        <?php if ($emp['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Yakin ingin menghapus karyawan ini?')">
                                            <input type="hidden" name="user_id" value="<?= $emp['id'] ?>">
                                            <button type="submit" 
                                                    name="delete_employee" 
                                                    class="btn btn-sm btn-danger"
                                                    title="Hapus">
                                                🗑️
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-info">
                <p>Total: <?= count($employees) ?> karyawan</p>
            </div>
        </main>
    </div>

    <!-- Add Employee Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Tambah Karyawan Baru</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required minlength="4">
                    <small>Minimal 4 karakter</small>
                </div>
                
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required minlength="6">
                    <small>Minimal 6 karakter</small>
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" required>
                        <option value="admin">Admin</option>
                        <option value="cashier">Kasir</option>
                    </select>
                </div>
                
                <button type="submit" name="add_employee" class="btn btn-primary">Tambah Karyawan</button>
            </form>
        </div>
    </div>

    <!-- Edit Employee Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Karyawan</h2>
            <form method="POST" action="">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="edit_username" disabled>
                    <small>Username tidak dapat diubah</small>
                </div>
                
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password" id="edit_password" minlength="6">
                    <small>Kosongkan jika tidak ingin mengubah password</small>
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="full_name" id="edit_full_name" required>
                </div>
                
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" id="edit_role" required>
                        <option value="admin">Admin</option>
                        <option value="cashier">Kasir</option>
                    </select>
                </div>
                
                <button type="submit" name="update_employee" class="btn btn-primary">Update Karyawan</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        function openEditModal(employee) {
            document.getElementById('edit_user_id').value = employee.id;
            document.getElementById('edit_username').value = employee.username;
            document.getElementById('edit_email').value = employee.email;
            document.getElementById('edit_full_name').value = employee.full_name;
            document.getElementById('edit_role').value = employee.role;
            document.getElementById('edit_password').value = '';
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>