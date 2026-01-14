<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $variant_id = (int)$_POST['variant_id'];
    $stock = (int)$_POST['stock'];
    
    try {
        $stmt = $pdo->prepare("UPDATE product_variants SET stock = :stock WHERE id = :id");
        $stmt->execute([':stock' => $stock, ':id' => $variant_id]);
        $_SESSION['success'] = "Stok berhasil diupdate!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal update stok: " . $e->getMessage();
    }
    redirect('stock.php');
}

// Filter with auto-search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$stock_filter = isset($_GET['stock_filter']) ? sanitize($_GET['stock_filter']) : '';

$query = "
    SELECT pv.*, p.name as product_name, p.brand, p.image, c.name as category_name
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
";

$params = [];

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.brand LIKE ? OR pv.variant_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($stock_filter === 'low') {
    $query .= " AND pv.stock < 10";
} elseif ($stock_filter === 'out') {
    $query .= " AND pv.stock = 0";
}

$query .= " ORDER BY pv.stock ASC, p.name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$variants = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Stok - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Kelola Stok Produk</h1>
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
                           placeholder="🔍 Cari produk atau varian..." 
                           value="<?= htmlspecialchars($search) ?>"
                           onkeyup="autoFilter()">
                    
                    <select name="stock_filter" id="stockFilterSelect" onchange="autoFilter()">
                        <option value="">Semua Stok</option>
                        <option value="low" <?= $stock_filter == 'low' ? 'selected' : '' ?>>Stok Menipis (&lt; 10)</option>
                        <option value="out" <?= $stock_filter == 'out' ? 'selected' : '' ?>>Stok Habis (0)</option>
                    </select>
                    
                    <?php if (!empty($search) || !empty($stock_filter)): ?>
                    <a href="stock.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Stock Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Gambar</th>
                                <th>Produk</th>
                                <th>Varian</th>
                                <th>SKU</th>
                                <th>Kategori</th>
                                <th>Stok Saat Ini</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($variants)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada data</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($variants as $variant): ?>
                                <tr>
                                    <td>
                                        <img src="../public/images/products/<?= htmlspecialchars($variant['image']) ?>" 
                                             alt="<?= htmlspecialchars($variant['product_name']) ?>"
                                             class="product-thumb"
                                             onerror="this.src='../public/images/no-image.jpg'">
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($variant['product_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($variant['brand']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($variant['variant_name']) ?></td>
                                    <td><code><?= htmlspecialchars($variant['sku']) ?></code></td>
                                    <td><?= htmlspecialchars($variant['category_name']) ?></td>
                                    <td class="text-center">
                                        <strong style="font-size: 18px;"><?= $variant['stock'] ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($variant['stock'] == 0): ?>
                                            <span class="badge badge-danger">Habis</span>
                                        <?php elseif ($variant['stock'] < 10): ?>
                                            <span class="badge badge-warning">Menipis</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Aman</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick='openStockModal(<?= json_encode($variant) ?>)' 
                                                class="btn btn-sm btn-primary"
                                                title="Update Stok">
                                            📦 Update
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-info">
                <p>Total: <?= count($variants) ?> varian produk</p>
            </div>
        </main>
    </div>

    <!-- Stock Update Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStockModal()">&times;</span>
            <h2>Update Stok</h2>
            
            <div id="variant-info" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <!-- Will be filled by JavaScript -->
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="variant_id" id="modal_variant_id">
                
                <div class="form-group">
                    <label>Stok Baru *</label>
                    <input type="number" 
                           name="stock" 
                           id="modal_stock" 
                           min="0" 
                           required>
                    <small>Masukkan jumlah stok yang tersedia</small>
                </div>
                
                <button type="submit" name="update_stock" class="btn btn-primary">💾 Update Stok</button>
            </form>
        </div>
    </div>

    <script>
        let timeout = null;
        
        function autoFilter() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                document.getElementById('autoFilterForm').submit();
            }, 500); // Delay 500ms after user stop typing
        }
        
        function openStockModal(variant) {
            document.getElementById('modal_variant_id').value = variant.id;
            document.getElementById('modal_stock').value = variant.stock;
            
            const info = `
                <strong>${variant.product_name}</strong><br>
                <small>Varian: ${variant.variant_name}</small><br>
                <small>SKU: ${variant.sku}</small><br>
                <div style="margin-top: 10px;">
                    <strong>Stok Saat Ini: ${variant.stock}</strong>
                </div>
            `;
            document.getElementById('variant-info').innerHTML = info;
            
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