<?php
// Enable error reporting untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/config.php';

// Must be logged in as customer
if (!isLoggedIn() || !isCustomer()) {
    $_SESSION['error'] = "Silakan login terlebih dahulu";
    redirect('../login.php');
}

$customer_email = $_SESSION['email'];

// Get all orders by customer email
$stmt = $pdo->prepare("
    SELECT o.*, p.payment_method, p.status as payment_status
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.customer_email = :email
    ORDER BY o.created_at DESC
");
$stmt->execute([':email' => $customer_email]);
$orders = $stmt->fetchAll();

// Status configuration
$status_config = [
    'pending' => ['label' => 'Menunggu Pembayaran', 'color' => 'warning', 'icon' => '⏳'],
    'paid' => ['label' => 'Dibayar', 'color' => 'info', 'icon' => '✅'],
    'processing' => ['label' => 'Diproses', 'color' => 'info', 'icon' => '📦'],
    'shipped' => ['label' => 'Dikirim', 'color' => 'primary', 'icon' => '🚚'],
    'delivered' => ['label' => 'Selesai', 'color' => 'success', 'icon' => '✅'],
    'cancelled' => ['label' => 'Dibatalkan', 'color' => 'danger', 'icon' => '❌']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .orders-page { padding: 40px 0; min-height: 80vh; }
        .orders-container { max-width: 1000px; margin: 0 auto; }
        .page-header { background: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .page-header h1 { font-size: 32px; color: #2c3e50; margin-bottom: 10px; }
        .page-header p { color: #7f8c8d; }
        .empty-orders { background: white; padding: 60px 30px; border-radius: 15px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .empty-icon { font-size: 80px; margin-bottom: 20px; opacity: 0.5; }
        .empty-orders h2 { font-size: 24px; color: #2c3e50; margin-bottom: 10px; }
        .empty-orders p { color: #7f8c8d; margin-bottom: 30px; }
        .order-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; overflow: hidden; transition: transform 0.3s; }
        .order-card:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.15); }
        .order-header { background: #f8f9fa; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e9ecef; }
        .order-number { font-weight: 600; color: #2c3e50; font-size: 16px; }
        .order-date { color: #7f8c8d; font-size: 14px; }
        .order-status { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 13px; }
        .status-warning { background: #fff3cd; color: #856404; }
        .status-info { background: #d1ecf1; color: #0c5460; }
        .status-success { background: #d4edda; color: #155724; }
        .status-danger { background: #f8d7da; color: #721c24; }
        .status-primary { background: #cce5ff; color: #004085; }
        .order-body { padding: 25px 30px; }
        .order-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .detail-item { display: flex; flex-direction: column; gap: 5px; }
        .detail-label { font-size: 12px; color: #7f8c8d; text-transform: uppercase; font-weight: 600; }
        .detail-value { font-size: 16px; color: #2c3e50; font-weight: 500; }
        .total-amount { font-size: 24px; color: #667eea; font-weight: bold; }
        .order-actions { display: flex; gap: 10px; padding-top: 20px; border-top: 1px solid #e9ecef; }
        @media (max-width: 768px) {
            .order-header { flex-direction: column; gap: 15px; align-items: flex-start; }
            .order-details { grid-template-columns: 1fr; }
            .order-actions { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="orders-page">
        <div class="container">
            <div class="orders-container">
                <div class="page-header">
                    <h1>📦 Pesanan Saya</h1>
                    <p>Kelola dan lacak semua pesanan Anda</p>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="empty-orders">
                        <div class="empty-icon">📭</div>
                        <h2>Belum Ada Pesanan</h2>
                        <p>Anda belum memiliki riwayat pesanan</p>
                        <a href="store.php" class="btn btn-primary">🛍️ Mulai Belanja</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): 
                        $status = $status_config[$order['status']];
                    ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <div class="order-number"><?= htmlspecialchars($order['order_number']) ?></div>
                                <div class="order-date">📅 <?= date('d F Y, H:i', strtotime($order['created_at'])) ?></div>
                            </div>
                            <span class="order-status status-<?= $status['color'] ?>">
                                <?= $status['icon'] ?> <?= $status['label'] ?>
                            </span>
                        </div>

                        <div class="order-body">
                            <div class="order-details">
                                <div class="detail-item">
                                    <div class="detail-label">Penerima</div>
                                    <div class="detail-value"><?= htmlspecialchars($order['customer_name']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Telepon</div>
                                    <div class="detail-value"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Metode Pembayaran</div>
                                    <div class="detail-value"><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Total Pembayaran</div>
                                    <div class="total-amount"><?= formatRupiah($order['total_amount']) ?></div>
                                </div>
                            </div>

                            <div class="detail-item" style="margin-top: 15px;">
                                <div class="detail-label">Alamat Pengiriman</div>
                                <div class="detail-value" style="line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                                </div>
                            </div>

                            <div class="order-actions">
                                <a href="order_status.php?order=<?= $order['order_number'] ?>" class="btn btn-primary">
                                    🔍 Lihat Detail & Lacak Pesanan
                                </a>
                                <?php if ($order['status'] === 'pending'): ?>
                                <a href="payment.php?order=<?= $order['order_number'] ?>" class="btn btn-warning" style="background: #f39c12; color: white;">
                                    💳 Bayar Sekarang
                                </a>
                                <?php endif; ?>
                                <?php if ($order['status'] === 'delivered'): ?>
                                <a href="warranty_claim.php?order_id=<?= $order['id'] ?>" 
                                    class="btn btn-warning" 
                                    style="background: #f39c12; color: white;">
                                   🛡️ Ajukan Garansi
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div style="text-align: center; margin-top: 30px; padding: 20px; background: white; border-radius: 10px;">
                        <p style="color: #7f8c8d;">Total <?= count($orders) ?> pesanan ditemukan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>