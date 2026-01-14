<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

// Get product info
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('products.php');
}

// Handle add variant
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_variant'])) {
        $variant_name = sanitize($_POST['variant_name']);
        $ram = sanitize($_POST['ram']);
        $storage = sanitize($_POST['storage']);
        $color = sanitize($_POST['color']);
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $sku = sanitize($_POST['sku']);
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO product_variants (product_id, variant_name, ram, storage, color, price, stock, sku)
                VALUES (:product_id, :variant_name, :ram, :storage, :color, :price, :stock, :sku)
            ");
            $stmt->execute([
                ':product_id' => $product_id,
                ':variant_name' => $variant_name,
                ':ram' => $ram,
                ':storage' => $storage,
                ':color' => $color,
                ':price' => $price,
                ':stock' => $stock,
                ':sku' => $sku
            ]);
            $_SESSION['success'] = "Varian berhasil ditambahkan!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal menambah varian: " . $e->getMessage();
        }
        // DIPERBAIKI: Ganti jadi product_variants.php
        redirect("product_variants.php?product_id=$product_id");
    }
    
    if (isset($_POST['update_variant'])) {
        $variant_id = (int)$_POST['variant_id'];
        $variant_name = sanitize($_POST['variant_name']);
        $ram = sanitize($_POST['ram']);
        $storage = sanitize($_POST['storage']);
        $color = sanitize($_POST['color']);
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $sku = sanitize($_POST['sku']);
        
        try {
            $stmt = $pdo->prepare("
                UPDATE product_variants 
                SET variant_name = :variant_name, ram = :ram, storage = :storage, 
                    color = :color, price = :price, stock = :stock, sku = :sku
                WHERE id = :id
            ");
            $stmt->execute([
                ':variant_name' => $variant_name,
                ':ram' => $ram,
                ':storage' => $storage,
                ':color' => $color,
                ':price' => $price,
                ':stock' => $stock,
                ':sku' => $sku,
                ':id' => $variant_id
            ]);
            $_SESSION['success'] = "Varian berhasil diupdate!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal update varian: " . $e->getMessage();
        }
        redirect("product_variants.php?product_id=$product_id");
    }
    
    if (isset($_POST['delete_variant'])) {
        $variant_id = (int)$_POST['variant_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM product_variants WHERE id = :id");
            $stmt->execute([':id' => $variant_id]);
            $_SESSION['success'] = "Varian berhasil dihapus!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal menghapus varian: " . $e->getMessage();
        }
        redirect("product_variants.php?product_id=$product_id");
    }
}

// Get variants
$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = :product_id ORDER BY price ASC");
$stmt->execute([':product_id' => $product_id]);
$variants = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Varian - <?= htmlspecialchars($product['name']) ?></title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <div>
                    <h1>Kelola Varian Produk</h1>
                    <p><?= htmlspecialchars($product['name']) ?> - <?= htmlspecialchars($product['brand']) ?></p>
                </div>
                <div>
                    <button onclick="openAddModal()" class="btn btn-primary">+ Tambah Varian</button>
                    <a href="products.php" class="btn btn-secondary">← Kembali</a>
                </div>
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

            <!-- Variants Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Varian</th>
                                <th>RAM</th>
                                <th>Storage</th>
                                <th>Warna</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>SKU</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($variants)): ?>
                                <tr>
                                    <td colspan="9" class="text-center">Belum ada varian</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($variants as $variant): ?>
                                <tr>
                                    <td><?= $variant['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($variant['variant_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($variant['ram']) ?></td>
                                    <td><?= htmlspecialchars($variant['storage']) ?></td>
                                    <td><?= htmlspecialchars($variant['color']) ?></td>
                                    <td><?= formatRupiah($variant['price']) ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-<?= $variant['stock'] < 10 ? 'danger' : 'success' ?>">
                                            <?= $variant['stock'] ?>
                                        </span>
                                    </td>
                                    <td><code><?= htmlspecialchars($variant['sku']) ?></code></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button onclick='openEditModal(<?= json_encode($variant) ?>)' 
                                                    class="btn btn-sm btn-info"
                                                    title="Edit">
                                                ✏️
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus varian ini?')">
                                                <input type="hidden" name="variant_id" value="<?= $variant['id'] ?>">
                                                <button type="submit" 
                                                        name="delete_variant" 
                                                        class="btn btn-sm btn-danger"
                                                        title="Hapus">
                                                    🗑️
                                                </button>
                                            </form>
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
                <p>Total: <?= count($variants) ?> varian</p>
            </div>
        </main>
    </div>

    <!-- Add Variant Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Tambah Varian Baru</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Nama Varian *</label>
                    <input type="text" name="variant_name" required 
                           placeholder="Contoh: iPhone 15 Pro 8/256GB Natural Titanium">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>RAM *</label>
                        <input type="text" name="ram" required placeholder="8GB">
                    </div>
                    
                    <div class="form-group">
                        <label>Storage *</label>
                        <input type="text" name="storage" required placeholder="256GB">
                    </div>
                    
                    <div class="form-group">
                        <label>Warna *</label>
                        <input type="text" name="color" required placeholder="Natural Titanium">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Harga *</label>
                        <input type="number" name="price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stok *</label>
                        <input type="number" name="stock" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>SKU *</label>
                    <input type="text" name="sku" required placeholder="APL-15P-8-256-NT">
                    <small>Kode unik untuk varian ini</small>
                </div>
                
                <button type="submit" name="add_variant" class="btn btn-primary">Tambah Varian</button>
            </form>
        </div>
    </div>

    <!-- Edit Variant Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Varian</h2>
            <form method="POST" action="">
                <input type="hidden" name="variant_id" id="edit_variant_id">
                
                <div class="form-group">
                    <label>Nama Varian *</label>
                    <input type="text" name="variant_name" id="edit_variant_name" required>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>RAM *</label>
                        <input type="text" name="ram" id="edit_ram" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Storage *</label>
                        <input type="text" name="storage" id="edit_storage" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Warna *</label>
                        <input type="text" name="color" id="edit_color" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Harga *</label>
                        <input type="number" name="price" id="edit_price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stok *</label>
                        <input type="number" name="stock" id="edit_stock" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>SKU *</label>
                    <input type="text" name="sku" id="edit_sku" required>
                </div>
                
                <button type="submit" name="update_variant" class="btn btn-primary">Update Varian</button>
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
        
        function openEditModal(variant) {
            document.getElementById('edit_variant_id').value = variant.id;
            document.getElementById('edit_variant_name').value = variant.variant_name;
            document.getElementById('edit_ram').value = variant.ram;
            document.getElementById('edit_storage').value = variant.storage;
            document.getElementById('edit_color').value = variant.color;
            document.getElementById('edit_price').value = variant.price;
            document.getElementById('edit_stock').value = variant.stock;
            document.getElementById('edit_sku').value = variant.sku;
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