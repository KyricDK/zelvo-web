<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $product_id > 0;

// Get product data if editing
$product = null;
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        redirect('products.php');
    }
}

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int)$_POST['category_id'];
    $name = sanitize($_POST['name']);
    $brand = sanitize($_POST['brand']);
    $description = sanitize($_POST['description']);
    $base_price = (float)$_POST['base_price'];
    $image = sanitize($_POST['image']);
    
    $errors = [];
    
    // Validation
    if (empty($name)) $errors[] = "Nama produk wajib diisi";
    if (empty($brand)) $errors[] = "Brand wajib diisi";
    if ($category_id <= 0) $errors[] = "Kategori wajib dipilih";
    if ($base_price <= 0) $errors[] = "Harga harus lebih dari 0";
    
    if (empty($errors)) {
        try {
            if ($is_edit) {
                // Update product
                $stmt = $pdo->prepare("
                    UPDATE products 
                    SET category_id = :category_id, name = :name, brand = :brand, 
                        description = :description, base_price = :base_price, image = :image
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':category_id' => $category_id,
                    ':name' => $name,
                    ':brand' => $brand,
                    ':description' => $description,
                    ':base_price' => $base_price,
                    ':image' => $image,
                    ':id' => $product_id
                ]);
                $_SESSION['success'] = "Produk berhasil diupdate!";
            } else {
                // Insert new product
                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, brand, description, base_price, image, is_active)
                    VALUES (:category_id, :name, :brand, :description, :base_price, :image, 1)
                ");
                $stmt->execute([
                    ':category_id' => $category_id,
                    ':name' => $name,
                    ':brand' => $brand,
                    ':description' => $description,
                    ':base_price' => $base_price,
                    ':image' => $image
                ]);
                $_SESSION['success'] = "Produk berhasil ditambahkan!";
            }
            redirect('products.php');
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
    <title><?= $is_edit ? 'Edit' : 'Tambah' ?> Produk - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1><?= $is_edit ? 'Edit' : 'Tambah' ?> Produk</h1>
                <a href="products.php" class="btn btn-secondary">← Kembali</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Nama Produk *</label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               value="<?= $is_edit ? htmlspecialchars($product['name']) : '' ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="brand">Brand *</label>
                        <input type="text" 
                               id="brand" 
                               name="brand" 
                               value="<?= $is_edit ? htmlspecialchars($product['brand']) : '' ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Kategori *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" 
                                    <?= ($is_edit && $product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="base_price">Harga Dasar *</label>
                        <input type="number" 
                               id="base_price" 
                               name="base_price" 
                               value="<?= $is_edit ? $product['base_price'] : '' ?>" 
                               step="0.01" 
                               min="0"
                               required>
                        <small>Harga ini akan menjadi harga referensi, harga sebenarnya ditentukan di varian</small>
                    </div>

                    <div class="form-group">
                        <label for="image">Nama File Gambar</label>
                        <input type="text" 
                               id="image" 
                               name="image" 
                               value="<?= $is_edit ? htmlspecialchars($product['image']) : '' ?>" 
                               placeholder="contoh: iphone_15.jpg">
                        <small>Upload gambar manual ke folder: public/images/products/</small>
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi</label>
                        <textarea id="description" 
                                  name="description" 
                                  rows="5"><?= $is_edit ? htmlspecialchars($product['description']) : '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <?= $is_edit ? '💾 Update Produk' : '➕ Tambah Produk' ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>

                <?php if ($is_edit): ?>
                <hr style="margin: 30px 0;">
                <div class="alert alert-info">
                    <strong>💡 Info:</strong> Setelah menyimpan produk, jangan lupa tambahkan varian produk di menu 
                    <a href="product_variants.php?product_id=<?= $product_id ?>">Kelola Varian</a>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>