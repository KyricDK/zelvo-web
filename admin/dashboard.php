<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('../cashier/dashboard.php');
}

// Get statistics
$stats = [];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$stats['products'] = $stmt->fetch()['total'];

// Total orders
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
$stats['orders'] = $stmt->fetch()['total'];

// Pending orders
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending' OR status = 'paid'");
$stats['pending_orders'] = $stmt->fetch()['total'];

// Total revenue
$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

// Recent orders
$stmt = $pdo->query("
    SELECT o.*, p.status as payment_status
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    ORDER BY o.created_at DESC
    LIMIT 10
");
$recent_orders = $stmt->fetchAll();

// Top products
$stmt = $pdo->query("
    SELECT p.*, COUNT(oi.id) as order_count, SUM(oi.subtotal) as total_sales
    FROM products p
    LEFT JOIN product_variants pv ON p.id = pv.product_id
    LEFT JOIN order_items oi ON pv.id = oi.product_variant_id
    GROUP BY p.id
    ORDER BY order_count DESC
    LIMIT 5
");
$top_products = $stmt->fetchAll();

// Low stock variants
$stmt = $pdo->query("
    SELECT pv.*, p.name as product_name
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    WHERE pv.stock < 10 AND p.is_active = 1
    ORDER BY pv.stock ASC
    LIMIT 5
");
$low_stock = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Zelvo</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Dashboard</h1>
                <p>Selamat datang, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <h3><?= $stats['products'] ?></h3>
                        <p>Total Produk</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🛒</div>
                    <div class="stat-info">
                        <h3><?= $stats['orders'] ?></h3>
                        <p>Total Pesanan</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-info">
                        <h3><?= $stats['pending_orders'] ?></h3>
                        <p>Pesanan Pending</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <h3><?= formatRupiah($stats['revenue']) ?></h3>
                        <p>Total Pendapatan</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Recent Orders -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Pesanan Terbaru</h2>
                        <a href="orders.php" class="btn btn-sm">Lihat Semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>
                                        <a href="order_detail.php?id=<?= $order['id'] ?>">
                                            <?= htmlspecialchars($order['order_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                    <td><?= formatRupiah($order['total_amount']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $order['status'] ?>">
                                            <?= strtoupper($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Produk Terlaris</h2>
                        <a href="products.php" class="btn btn-sm">Kelola Produk</a>
                    </div>
                    <div class="product-list">
                        <?php foreach ($top_products as $product): ?>
                        <div class="product-item">
                            <div class="product-info">
                                <strong><?= htmlspecialchars($product['name']) ?></strong>
                                <span><?= $product['order_count'] ?? 0 ?> terjual</span>
                            </div>
                            <div class="product-sales">
                                <?= formatRupiah($product['total_sales'] ?? 0) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <?php if (!empty($low_stock)): ?>
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>⚠️ Stok Menipis</h2>
                        <a href="stock.php" class="btn btn-sm">Kelola Stok</a>
                    </div>
                    <div class="alert-list">
                        <?php foreach ($low_stock as $variant): ?>
                        <div class="alert-item">
                            <div class="alert-info">
                                <strong><?= htmlspecialchars($variant['product_name']) ?></strong>
                                <span><?= htmlspecialchars($variant['variant_name']) ?></span>
                            </div>
                            <div class="alert-stock">
                                <span class="stock-warning">Stok: <?= $variant['stock'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>