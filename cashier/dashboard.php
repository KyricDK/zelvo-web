<?php
require_once '../includes/config.php';
requireLogin();

if (!isCashier() && !isAdmin()) {
    redirect('../admin/dashboard.php');
}

// Get statistics
$stats = [];

// Today's orders
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()");
$stats['today_orders'] = $stmt->fetch()['total'];

// Pending orders
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status IN ('pending', 'paid')");
$stats['pending_orders'] = $stmt->fetch()['total'];

// Processing orders
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status = 'processing'");
$stats['processing_orders'] = $stmt->fetch()['total'];

// My processed orders today
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM orders 
    WHERE processed_by = :user_id 
    AND DATE(updated_at) = CURDATE()
");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$stats['my_orders'] = $stmt->fetch()['total'];

// Recent orders to process
$stmt = $pdo->query("
    SELECT o.*, p.status as payment_status
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.status IN ('pending', 'paid', 'processing')
    ORDER BY o.created_at DESC
    LIMIT 10
");
$recent_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Zelvo</title>
    <link rel="stylesheet" href="../public/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Dashboard Kasir</h1>
                <p>Selamat datang, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-info">
                        <h3><?= $stats['today_orders'] ?></h3>
                        <p>Pesanan Hari Ini</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-info">
                        <h3><?= $stats['pending_orders'] ?></h3>
                        <p>Menunggu Diproses</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <h3><?= $stats['processing_orders'] ?></h3>
                        <p>Sedang Diproses</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <h3><?= $stats['my_orders'] ?></h3>
                        <p>Saya Proses Hari Ini</p>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>Pesanan Perlu Diproses</h2>
                    <a href="orders.php" class="btn btn-sm btn-primary">Lihat Semua</a>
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada pesanan</td>
                                </tr>
                            <?php else: ?>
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
                                        <span class="badge badge-<?= $order['status'] == 'pending' ? 'warning' : ($order['status'] == 'paid' ? 'info' : 'primary') ?>">
                                            <?= strtoupper($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <a href="order_detail.php?id=<?= $order['id'] ?>" 
                                           class="btn btn-sm btn-info">
                                            Proses
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-section" style="margin-top: 30px;">
                <h2>Aksi Cepat</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                    <a href="orders.php?status=paid" class="btn btn-info" style="padding: 20px; text-align: center;">
                        <div style="font-size: 32px; margin-bottom: 10px;">💳</div>
                        <div>Pesanan Sudah Bayar</div>
                    </a>
                    <a href="orders.php?status=processing" class="btn btn-warning" style="padding: 20px; text-align: center;">
                        <div style="font-size: 32px; margin-bottom: 10px;">📦</div>
                        <div>Sedang Diproses</div>
                    </a>
                    <a href="orders.php?status=shipped" class="btn btn-primary" style="padding: 20px; text-align: center;">
                        <div style="font-size: 32px; margin-bottom: 10px;">🚚</div>
                        <div>Dalam Pengiriman</div>
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>