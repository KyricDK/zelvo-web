<?php
require_once '../includes/config.php';

// Get filters
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$brand = isset($_GET['brand']) ? sanitize($_GET['brand']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'popular';

// Build query
$query = "
    SELECT p.*, c.name as category_name, 
           MIN(pv.price) as min_price,
           MAX(pv.price) as max_price
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_variants pv ON p.id = pv.product_id
    WHERE p.is_active = 1
";

$conditions = [];
$params = [];

if ($category > 0) {
    $conditions[] = "p.category_id = ?";
    $params[] = $category;
}

if (!empty($brand)) {
    $conditions[] = "p.brand = ?";
    $params[] = $brand;
}

if (!empty($search)) {
    $conditions[] = "(p.name LIKE ? OR p.brand LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " GROUP BY p.id";

// Sorting
switch ($sort) {
    case 'price_asc':
        $query .= " ORDER BY min_price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY min_price DESC";
        break;
    case 'newest':
        $query .= " ORDER BY p.created_at DESC";
        break;
    default:
        $query .= " ORDER BY p.total_sold DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// Get brands
$brands = $pdo->query("SELECT DISTINCT brand FROM products ORDER BY brand")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="store-page">
        <div class="container">
            <div class="store-layout">
                <!-- Sidebar Filters -->
                <aside class="store-sidebar">
                    <h3>Filter</h3>
                    
                    <form method="GET" action="" id="autoFilterForm">
                        <!-- Search -->
                        <div class="filter-group">
                            <label>Cari Produk</label>
                            <input type="text" 
                                   name="search" 
                                   id="searchInput"
                                   value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Nama atau brand...">
                        </div>

                        <!-- Category -->
                        <div class="filter-group">
                            <label>Kategori</label>
                            <select name="category" id="categorySelect" onchange="autoFilter()">
                                <option value="0">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Brand -->
                        <div class="filter-group">
                            <label>Brand</label>
                            <select name="brand" id="brandSelect" onchange="autoFilter()">
                                <option value="">Semua Brand</option>
                                <?php foreach ($brands as $b): ?>
                                <option value="<?= htmlspecialchars($b['brand']) ?>" <?= $brand == $b['brand'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['brand']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Sort -->
                        <div class="filter-group">
                            <label>Urutkan</label>
                            <select name="sort" id="sortSelect" onchange="autoFilter()">
                                <option value="popular" <?= $sort == 'popular' ? 'selected' : '' ?>>Terpopuler</option>
                                <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Terbaru</option>
                                <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                                <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
                            </select>
                        </div>

                        <?php if (!empty($search) || $category > 0 || !empty($brand) || $sort != 'popular'): ?>
                        <a href="store.php" class="btn btn-secondary btn-block" style="margin-top: 10px;">Reset Filter</a>
                        <?php endif; ?>
                    </form>
                </aside>

                <!-- Products -->
                <div class="store-content">
                    <h1>Semua Produk</h1>
                    <p class="result-count">Menampilkan <?= count($products) ?> produk</p>
                    
                    <?php if (empty($products)): ?>
                        <p class="no-products">Tidak ada produk ditemukan</p>
                    <?php else: ?>
                        <div class="product-grid">
                            <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="images/products/<?= htmlspecialchars($product['image']) ?>" 
                                         alt="<?= htmlspecialchars($product['name']) ?>"
                                         onerror="this.src='images/no-image.jpg'">
                                </div>
                                <div class="product-info">
                                    <span class="product-category"><?= htmlspecialchars($product['category_name']) ?></span>
                                    <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                                    <p class="product-brand"><?= htmlspecialchars($product['brand']) ?></p>
                                    <div class="product-price">
                                        <?php if ($product['min_price'] == $product['max_price']): ?>
                                            <?= formatRupiah($product['min_price']) ?>
                                        <?php else: ?>
                                            <?= formatRupiah($product['min_price']) ?> - <?= formatRupiah($product['max_price']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-stats">
                                        <span>Terjual: <?= $product['total_sold'] ?></span>
                                    </div>
                                    <a href="product.php?id=<?= $product['id'] ?>" class="btn btn-secondary">Lihat Detail</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        let timeout = null;
        const searchInput = document.getElementById('searchInput');
        
        // Auto-submit saat ketik di search (dengan delay 500ms)
        searchInput.addEventListener('keyup', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                document.getElementById('autoFilterForm').submit();
            }, 500);
        });
        
        // Auto-submit saat dropdown berubah
        function autoFilter() {
            document.getElementById('autoFilterForm').submit();
        }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>