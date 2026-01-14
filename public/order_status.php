<?php
require_once '../includes/config.php';

$order_number = isset($_GET['order']) ? sanitize($_GET['order']) : '';

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, p.payment_method, p.status as payment_status, p.transaction_id
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.order_number = :order_number
");
$stmt->execute([':order_number' => $order_number]);
$order = $stmt->fetch();

if (!$order) {
    $error = "Pesanan tidak ditemukan";
} else {
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, pv.variant_name, p.name as product_name, p.brand, p.image
        FROM order_items oi
        JOIN product_variants pv ON oi.product_variant_id = pv.id
        JOIN products p ON pv.product_id = p.id
        WHERE oi.order_id = :order_id
    ");
    $stmt->execute([':order_id' => $order['id']]);
    $order_items = $stmt->fetchAll();
    
    // Get tracking history
    $stmt = $pdo->prepare("
        SELECT * FROM order_tracking 
        WHERE order_id = :order_id 
        ORDER BY created_at DESC
    ");
    $stmt->execute([':order_id' => $order['id']]);
    $tracking = $stmt->fetchAll();
}

$status_info = [
    'pending' => ['label' => 'Menunggu Pembayaran', 'color' => 'warning', 'icon' => '⏳'],
    'paid' => ['label' => 'Pembayaran Diterima', 'color' => 'info', 'icon' => '✓'],
    'processing' => ['label' => 'Sedang Diproses', 'color' => 'info', 'icon' => '📦'],
    'shipped' => ['label' => 'Dalam Pengiriman', 'color' => 'primary', 'icon' => '🚚'],
    'delivered' => ['label' => 'Terkirim', 'color' => 'success', 'icon' => '✓'],
    'cancelled' => ['label' => 'Dibatalkan', 'color' => 'danger', 'icon' => '✗']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .status-page {
            padding: 40px 0;
            min-height: 80vh;
        }
        .status-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .status-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .status-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 16px;
        }
        .status-badge.warning { background: #fff3cd; color: #856404; }
        .status-badge.info { background: #d1ecf1; color: #0c5460; }
        .status-badge.success { background: #d4edda; color: #155724; }
        .status-badge.danger { background: #f8d7da; color: #721c24; }
        .status-badge.primary { background: #cce5ff; color: #004085; }
        
        .order-details {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-label {
            font-weight: 600;
            color: #666;
        }
        .tracking-timeline {
            background: white;
            padding: 30px;
            border-radius: 10px;
        }
        .timeline-item {
            display: flex;
            gap: 20px;
            padding: 20px 0;
            border-left: 2px solid #667eea;
            margin-left: 10px;
            position: relative;
        }
        .timeline-item::before {
            content: '●';
            position: absolute;
            left: -8px;
            top: 20px;
            color: #667eea;
            font-size: 20px;
            background: white;
        }
        .timeline-item:last-child {
            border-left-color: transparent;
        }
        .timeline-content {
            flex: 1;
            padding-left: 10px;
        }
        .timeline-status {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .timeline-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .timeline-date {
            color: #999;
            font-size: 12px;
        }
        .order-items-list {
            margin-top: 20px;
        }
        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .order-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }
        .item-details {
            flex: 1;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="status-page">
        <div class="container">
            <div class="status-container">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <a href="index.php" class="btn btn-primary">Kembali ke Home</a>
                <?php else: ?>
                    <!-- Status Header -->
                    <div class="status-header">
                        <div class="status-icon">
                            <?= $status_info[$order['status']]['icon'] ?>
                        </div>
                        <h1>Status Pesanan</h1>
                        <p class="order-number"><?= htmlspecialchars($order['order_number']) ?></p>
                        <span class="status-badge <?= $status_info[$order['status']]['color'] ?>">
                            <?= $status_info[$order['status']]['label'] ?>
                        </span>
                    </div>

                    <!-- Order Details -->
                    <div class="order-details">
                        <h2>Detail Pesanan</h2>
                        <div class="detail-row">
                            <span class="detail-label">Nama Penerima</span>
                            <span><?= htmlspecialchars($order['customer_name']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email</span>
                            <span><?= htmlspecialchars($order['customer_email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Telepon</span>
                            <span><?= htmlspecialchars($order['customer_phone']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Alamat Pengiriman</span>
                            <span><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Metode Pembayaran</span>
                            <span><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></span>
                        </div>
                        <?php if ($order['transaction_id']): ?>
                        <div class="detail-row">
                            <span class="detail-label">ID Transaksi</span>
                            <span><?= htmlspecialchars($order['transaction_id']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-row">
                            <span class="detail-label">Total Pembayaran</span>
                            <strong><?= formatRupiah($order['total_amount']) ?></strong>
                        </div>

                        <!-- Order Items -->
                        <h3 style="margin-top: 30px;">Produk yang Dipesan</h3>
                        <div class="order-items-list">
                            <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <img src="images/products/<?= htmlspecialchars($item['image']) ?>" 
                                     alt="<?= htmlspecialchars($item['product_name']) ?>"
                                     onerror="this.src='images/no-image.jpg'">
                                <div class="item-details">
                                    <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                    <p><?= htmlspecialchars($item['variant_name']) ?></p>
                                    <p><?= $item['quantity'] ?> x <?= formatRupiah($item['price']) ?></p>
                                </div>
                                <div>
                                    <strong><?= formatRupiah($item['subtotal']) ?></strong>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Tracking Timeline -->
                    <div class="tracking-timeline">
                        <h2>Riwayat Pelacakan</h2>
                        <?php foreach ($tracking as $track): ?>
                        <div class="timeline-item">
                            <div class="timeline-content">
                                <div class="timeline-status"><?= ucfirst($track['status']) ?></div>
                                <div class="timeline-description"><?= htmlspecialchars($track['description']) ?></div>
                                <div class="timeline-date"><?= date('d M Y, H:i', strtotime($track['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="text-align: center; margin-top: 30px;">
                        <a href="store.php" class="btn btn-primary">Lanjut Belanja</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>