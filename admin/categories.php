<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

// Handle add/edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
            $stmt->execute([':name' => $name, ':description' => $description]);
            $_SESSION['success'] = "Kategori berhasil ditambahkan!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal menambah kategori: " . $e->getMessage();
        }
        redirect('categories.php');
    }
    
    if (isset($_POST['update_category'])) {
        $id = (int)$_POST['category_id'];
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        
        try {
            $stmt = $pdo->prepare("UPDATE categories SET name = :name, description = :description WHERE id = :id");
            $stmt->execute([':name' => $name, ':description' => $description, ':id' => $id]);
            $_SESSION['success'] = "Kategori berhasil diupdate!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal update kategori: " . $e->getMessage();
        }
        redirect('categories.php');
    }
    
    if (isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        
        try {
            // Check if category has products
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE category_id = :id");
            $stmt->execute([':id' => $id]);
            $count = $stmt->fetch()['total'];
            
            if ($count > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus kategori yang masih memiliki produk!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $_SESSION['success'] = "Kategori berhasil dihapus!";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal menghapus kategori: " . $e->getMessage();
        }
        redirect('categories.php');
    }
}

// Get all categories with product count
$stmt = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
    GROUP BY c.id
    ORDER BY c.name
");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Kelola Kategori</h1>
                <button onclick="openAddModal()" class="btn btn-primary">+ Tambah Kategori</button>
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

            <!-- Categories Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Produk</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Belum ada kategori</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><?= $cat['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($cat['description']) ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-info"><?= $cat['product_count'] ?></span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($cat['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button onclick='openEditModal(<?= json_encode($cat) ?>)' 
                                                    class="btn btn-sm btn-info"
                                                    title="Edit">
                                                ✏️
                                            </button>
                                            <?php if ($cat['product_count'] == 0): ?>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                                <button type="submit" 
                                                        name="delete_category" 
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
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-info">
                <p>Total: <?= count($categories) ?> kategori</p>
            </div>
        </main>
    </div>

    <!-- Add Category Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Tambah Kategori Baru</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Nama Kategori *</label>
                    <input type="text" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                
                <button type="submit" name="add_category" class="btn btn-primary">Tambah Kategori</button>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Kategori</h2>
            <form method="POST" action="">
                <input type="hidden" name="category_id" id="edit_category_id">
                
                <div class="form-group">
                    <label>Nama Kategori *</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" id="edit_description" rows="3"></textarea>
                </div>
                
                <button type="submit" name="update_category" class="btn btn-primary">Update Kategori</button>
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
        
        function openEditModal(category) {
            document.getElementById('edit_category_id').value = category.id;
            document.getElementById('edit_name').value = category.name;
            document.getElementById('edit_description').value = category.description || '';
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