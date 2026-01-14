<?php
require_once '../includes/config.php';

// Get recommended products (top selling)
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, 
           MIN(pv.price) as min_price,
           MAX(pv.price) as max_price
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_variants pv ON p.id = pv.product_id
    WHERE p.is_active = 1
    GROUP BY p.id
    ORDER BY p.total_sold DESC
    LIMIT 6
");
$stmt->execute();
$recommended = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zelvo - Toko Smartphone Terpercaya</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main>
        <!-- Hero Section -->
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1>Temukan Smartphone Impianmu</h1>
                    <p>Koleksi smartphone terlengkap dengan harga terbaik</p>
                    <a href="store.php" class="btn btn-primary">Belanja Sekarang</a>
                </div>
            </div>
        </section>

        <!-- Recommended Products -->
        <section class="products">
            <div class="container">
                <h2>Rekomendasi Terlaris</h2>
                <div class="product-grid">
                    <?php foreach ($recommended as $product): ?>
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
            </div>
        </section>

        <!-- Features -->
        <section class="features">
            <div class="container">
                <div class="feature-grid">
                    <div class="feature-item">
                        <h3>🚚 Gratis Ongkir</h3>
                        <p>Untuk pembelian di atas 5 juta</p>
                    </div>
                    <div class="feature-item">
                        <h3>✅ Produk Original</h3>
                        <p>100% garansi resmi</p>
                    </div>
                    <div class="feature-item">
                        <h3>💳 Pembayaran Aman</h3>
                        <p>Berbagai metode pembayaran</p>
                    </div>
                    <div class="feature-item">
                        <h3>📞 Customer Support</h3>
                        <p>Siap membantu 24/7</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>