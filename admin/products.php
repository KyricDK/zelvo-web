<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

// Handle delete product
if (isset($_POST['delete_product'])) {
    $id = (int)$_POST['product_id'];
    try {
        $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['success'] = "Produk berhasil dihapus!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal menghapus produk: " . $e->getMessage();
    }
    redirect('products.php');
}

// Handle stock update
if (isset($_POST['update_stock'])) {
    $variant_id = (int)$_POST['variant_id'];
    $stock = (int)$_POST['stock'];
    
    try {
        $stmt = $pdo->prepare("UPDATE product_variants SET stock = :stock WHERE id = :id");
        $stmt->execute([':stock' => $stock, ':id' => $variant_id]);
        $_SESSION['success'] = "Stok berhasil diupdate!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal update stok: " . $e->getMessage();
    }
    redirect('products.php');
}

// Get all products with auto-search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$query = "
    SELECT p.*, c.name as category_name,
           COUNT(DISTINCT pv.id) as variant_count,
           SUM(pv.stock) as total_stock
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_variants pv ON p.id = pv.product_id
    WHERE p.is_active = 1
";

$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(p.name LIKE ? OR p.brand LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category > 0) {
    $conditions[] = "p.category_id = ?";
    $params[] = $category;
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " GROUP BY p.id ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get all variants for stock modal
$all_variants = $pdo->query("
    SELECT pv.*, p.name as product_name, p.brand
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    WHERE p.is_active = 1
    ORDER BY p.name, pv.variant_name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Kelola Produk</h1>
                <a href="product_form.php" class="btn btn-primary">+ Tambah Produk</a>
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

            <!-- Auto Search Filter -->
            <div class="filter-box">
                <form method="GET" action="" class="filter-form" id="autoFilterForm">
                    <input type="text" 
                           name="search" 
                           id="searchInput"
                           placeholder="Cari produk atau brand..." 
                           value="<?= htmlspecialchars($search) ?>">
                    
                    <select name="category" id="categorySelect" onchange="autoFilter()">
                        <option value="0">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <?php if (!empty($search) || $category > 0): ?>
                    <a href="products.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Products Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Gambar</th>
                                <th>Nama Produk</th>
                                <th>Brand</th>
                                <th>Kategori</th>
                                <th>Harga Dasar</th>
                                <th>Varian</th>
                                <th>Stok</th>
                                <th>Terjual</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="10" class="text-center">Tidak ada produk</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= $product['id'] ?></td>
                                    <td>
                                        <img src="../public/images/products/<?= htmlspecialchars($product['image']) ?>" 
                                             alt="<?= htmlspecialchars($product['name']) ?>"
                                             class="product-thumb"
                                             onerror="this.src='../public/images/no-image.jpg'">
                                    </td>
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($product['brand']) ?></td>
                                    <td><?= htmlspecialchars($product['category_name']) ?></td>
                                    <td><?= formatRupiah($product['base_price']) ?></td>
                                    <td class="text-center"><?= $product['variant_count'] ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= $product['total_stock'] < 10 ? 'badge-danger' : 'badge-success' ?>">
                                            <?= $product['total_stock'] ?? 0 ?>
                                        </span>
                                    </td>
                                    <td class="text-center"><?= $product['total_sold'] ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="product_form.php?id=<?= $product['id'] ?>" 
                                               class="btn btn-sm btn-info" title="Edit">Edit</a>
                                            <a href="product_variants.php?product_id=<?= $product['id'] ?>" 
                                               class="btn btn-sm btn-warning" title="Kelola Varian">Varian</a>
                                            <button type="button" onclick="openStockModal(<?= $product['id'] ?>)" 
                                                    class="btn btn-sm btn-success" title="Update Stok">Stok</button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <button type="submit" name="delete_product" 
                                                        class="btn btn-sm btn-danger" title="Hapus">Hapus</button>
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
                <p>Total: <?= count($products) ?> produk</p>
            </div>
        </main>
    </div>

    <!-- Stock Update Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <span class="close" onclick="closeStockModal()">&times;</span>
            <h2>Update Stok Produk</h2>
            <div id="stockVariantList"></div>
        </div>
    </div>

    <script>
        const allVariants = <?= json_encode($all_variants) ?>;
        
        let timeout = null;
        const searchInput = document.getElementById('searchInput');
        
        searchInput.addEventListener('keyup', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                document.getElementById('autoFilterForm').submit();
            }, 500);
        });
        
        function autoFilter() {
            document.getElementById('autoFilterForm').submit();
        }
        
        function openStockModal(productId) {
            const variants = allVariants.filter(v => v.product_id == productId);
            
            let html = '';
            if (variants.length === 0) {
                html = '<p style="text-align: center; color: #7f8c8d;">Belum ada varian untuk produk ini</p>';
            } else {
                html = '<div style="max-height: 400px; overflow-y: auto;">';
                variants.forEach(v => {
                    const stockClass = v.stock < 10 ? 'badge-danger' : 'badge-success';
                    html += `
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 10px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <div>
                                    <strong>${v.variant_name}</strong><br>
                                    <small style="color: #7f8c8d;">SKU: ${v.sku}</small>
                                </div>
                                <span class="badge ${stockClass}">Stok: ${v.stock}</span>
                            </div>
                            <form method="POST" action="" style="display: flex; gap: 10px; align-items: center;">
                                <input type="hidden" name="variant_id" value="${v.id}">
                                <input type="number" name="stock" value="${v.stock}" min="0" 
                                       style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                <button type="submit" name="update_stock" class="btn btn-sm btn-primary">Update</button>
                            </form>
                        </div>
                    `;
                });
                html += '</div>';
            }
            
            document.getElementById('stockVariantList').innerHTML = html;
            document.getElementById('stockModal').style.display = 'block';
        }
        
        function closeStockModal() {
            document.getElementById('stockModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('stockModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>