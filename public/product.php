<?php
require_once '../includes/config.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get product details
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = :id AND p.is_active = 1
");
$stmt->execute([':id' => $product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('store.php');
}

// Get variants
$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = :id ORDER BY price ASC");
$stmt->execute([':id' => $product_id]);
$variants = $stmt->fetchAll();

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $variant_id = (int)$_POST['variant_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add or update cart
    if (isset($_SESSION['cart'][$variant_id])) {
        $_SESSION['cart'][$variant_id] += $quantity;
    } else {
        $_SESSION['cart'][$variant_id] = $quantity;
    }
    
    $_SESSION['success'] = "Produk berhasil ditambahkan ke keranjang!";
    redirect('cart.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="product-detail">
        <div class="container">
            <nav class="breadcrumb">
                <a href="index.php">Home</a> / 
                <a href="store.php">Store</a> / 
                <span><?= htmlspecialchars($product['name']) ?></span>
            </nav>

            <div class="product-layout">
                <!-- Product Image -->
                <div class="product-image-main">
                    <img src="images/products/<?= htmlspecialchars($product['image']) ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>"
                         onerror="this.src='images/no-image.jpg'">
                </div>

                <!-- Product Info -->
                <div class="product-details">
                    <span class="product-category"><?= htmlspecialchars($product['category_name']) ?></span>
                    <h1><?= htmlspecialchars($product['name']) ?></h1>
                    <p class="product-brand"><?= htmlspecialchars($product['brand']) ?></p>
                    <div class="product-stats">
                        <span>⭐ Terjual: <?= $product['total_sold'] ?> unit</span>
                    </div>

                    <form method="POST" action="" id="addToCartForm">
                        <!-- Variant Selection -->
                        <div class="variant-selection">
                            <h3>Pilih Varian</h3>
                            <?php foreach ($variants as $index => $variant): ?>
                            <label class="variant-option">
                                <input type="radio" 
                                       name="variant_id" 
                                       value="<?= $variant['id'] ?>" 
                                       data-price="<?= $variant['price'] ?>"
                                       data-stock="<?= $variant['stock'] ?>"
                                       <?= $index === 0 ? 'checked' : '' ?>
                                       required>
                                <div class="variant-info">
                                    <span class="variant-name"><?= htmlspecialchars($variant['variant_name']) ?></span>
                                    <span class="variant-specs">
                                        <?= htmlspecialchars($variant['ram']) ?> / 
                                        <?= htmlspecialchars($variant['storage']) ?> - 
                                        <?= htmlspecialchars($variant['color']) ?>
                                    </span>
                                    <span class="variant-price"><?= formatRupiah($variant['price']) ?></span>
                                    <span class="variant-stock">Stok: <?= $variant['stock'] ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <!-- Quantity -->
                        <div class="quantity-selection">
                            <label for="quantity">Jumlah</label>
                            <input type="number" 
                                   id="quantity" 
                                   name="quantity" 
                                   value="1" 
                                   min="1" 
                                   max="10" 
                                   required>
                        </div>

                        <!-- Price Display -->
                        <div class="price-display">
                            <span class="label">Total Harga</span>
                            <span class="price" id="totalPrice"><?= formatRupiah($variants[0]['price']) ?></span>
                        </div>

                        <!-- Actions -->
                        <div class="product-actions">
                            <button type="submit" name="add_to_cart" class="btn btn-primary">
                                🛒 Tambah ke Keranjang
                            </button>
                            <a href="store.php" class="btn btn-secondary">Kembali ke Store</a>
                        </div>
                    </form>

                    <!-- Description -->
                    <div class="product-description">
                        <h3>Deskripsi Produk</h3>
                        <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Update total price when variant or quantity changes
        const form = document.getElementById('addToCartForm');
        const quantityInput = document.getElementById('quantity');
        const totalPriceEl = document.getElementById('totalPrice');
        
        function updateTotalPrice() {
            const selectedVariant = form.querySelector('input[name="variant_id"]:checked');
            if (selectedVariant) {
                const price = parseFloat(selectedVariant.dataset.price);
                const stock = parseInt(selectedVariant.dataset.stock);
                const quantity = parseInt(quantityInput.value);
                
                // Update max quantity based on stock
                quantityInput.max = stock;
                if (quantity > stock) {
                    quantityInput.value = stock;
                }
                
                const total = price * parseInt(quantityInput.value);
                totalPriceEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            }
        }
        
        form.querySelectorAll('input[name="variant_id"]').forEach(radio => {
            radio.addEventListener('change', updateTotalPrice);
        });
        
        quantityInput.addEventListener('input', updateTotalPrice);
    </script>
</body>
</html>