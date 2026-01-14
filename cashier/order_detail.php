<?php
require_once '../includes/config.php';
requireLogin();

if (!isCashier() && !isAdmin()) {
    redirect('../admin/dashboard.php');
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, p.payment_method, p.status as payment_status, p.transaction_id,
           u.full_name as processed_by_name
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    LEFT JOIN users u ON o.processed_by = u.id
    WHERE o.id = :id
");
$stmt->execute([':id' => $order_id]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, pv.variant_name, pv.sku, p.name as product_name, p.brand, p.image
    FROM order_items oi
    JOIN product_variants pv ON oi.product_variant_id = pv.id
    JOIN products p ON pv.product_id = p.id
    WHERE oi.order_id = :order_id
");
$stmt->execute([':order_id' => $order_id]);
$order_items = $stmt->fetchAll();

// Get tracking history
$stmt = $pdo->prepare("
    SELECT * FROM order_tracking 
    WHERE order_id = :order_id 
    ORDER BY created_at DESC
");
$stmt->execute([':order_id' => $order_id]);
$tracking = $stmt->fetchAll();

$status_badges = [
    'pending' => 'warning',
    'paid' => 'info',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Kasir</title>
    <link rel="stylesheet" href="../public/css/admin.css">
    <style>
        .order-detail-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .detail-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
        }
        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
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
        .timeline-item {
            padding: 15px;
            border-left: 3px solid #3498db;
            margin-left: 10px;
            position: relative;
            margin-bottom: 20px;
        }
        .timeline-item::before {
            content: '●';
            position: absolute;
            left: -9px;
            top: 15px;
            color: #3498db;
            background: white;
            font-size: 16px;
        }
        @media print {
            .admin-sidebar, .admin-header, .btn, .action-buttons {
                display: none !important;
            }
            .admin-content {
                margin-left: 0 !important;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Detail Pesanan #<?= htmlspecialchars($order['order_number']) ?></h1>
                
                <div>
                    <a href="print_receipt.php?id=<?= $order['id'] ?>" 
                     class="btn btn-success" 
                     target="_blank">
                     🖨️ Print Struk
                     </a>
                    
                    <a href="orders.php" class="btn btn-primary">← Kembali</a>
                </div>
            </div>

            <div class="order-detail-grid">
                <!-- Order Info -->
                <div>
                    <div class="detail-card">
                        <h2>Informasi Pesanan</h2>
                        <div class="detail-row">
                            <span class="detail-label">Nomor Pesanan</span>
                            <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Tanggal Pesanan</span>
                            <span><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status</span>
                            <span class="badge badge-<?= $status_badges[$order['status']] ?>">
                                <?= strtoupper($order['status']) ?>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Diproses Oleh</span>
                            <span><?= $order['processed_by_name'] ? htmlspecialchars($order['processed_by_name']) : 'Belum diproses' ?></span>
                        </div>
                    </div>

                    <div class="detail-card" style="margin-top: 20px;">
                        <h2>Informasi Customer</h2>
                        <div class="detail-row">
                            <span class="detail-label">Nama</span>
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
                    </div>

                    <div class="detail-card" style="margin-top: 20px;">
                        <h2>Item Pesanan</h2>
                        <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <img src="../public/images/products/<?= htmlspecialchars($item['image']) ?>" 
                                 alt="<?= htmlspecialchars($item['product_name']) ?>"
                                 onerror="this.src='../public/images/no-image.jpg'">
                            <div class="item-details">
                                <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                <p><?= htmlspecialchars($item['variant_name']) ?></p>
                                <small>SKU: <?= htmlspecialchars($item['sku']) ?></small>
                                <p><?= $item['quantity'] ?> x <?= formatRupiah($item['price']) ?></p>
                            </div>
                            <div>
                                <strong><?= formatRupiah($item['subtotal']) ?></strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Summary & Tracking -->
                <div>
                    <div class="detail-card">
                        <h2>Pembayaran</h2>
                        <div class="detail-row">
                            <span class="detail-label">Metode</span>
                            <span><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status</span>
                            <span class="badge badge-<?= $order['payment_status'] == 'success' ? 'success' : 'warning' ?>">
                                <?= strtoupper($order['payment_status']) ?>
                            </span>
                        </div>
                        <?php if ($order['transaction_id']): ?>
                        <div class="detail-row">
                            <span class="detail-label">ID Transaksi</span>
                            <span><?= htmlspecialchars($order['transaction_id']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-row" style="margin-top: 20px; border-top: 2px solid #2c3e50;">
                            <span class="detail-label"><strong>Total</strong></span>
                            <strong><?= formatRupiah($order['total_amount']) ?></strong>
                        </div>
                    </div>

                    <div class="detail-card" style="margin-top: 20px;">
                        <h2>Tracking Pengiriman</h2>
                        <?php foreach ($tracking as $track): ?>
                        <div class="timeline-item">
                            <strong><?= ucfirst($track['status']) ?></strong>
                            <p style="color: #7f8c8d; font-size: 14px; margin: 5px 0;">
                                <?= htmlspecialchars($track['description']) ?>
                            </p>
                            <small style="color: #95a5a6;">
                                <?= date('d M Y, H:i', strtotime($track['created_at'])) ?>
                            </small>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($order['status'] != 'delivered' && $order['status'] != 'cancelled'): ?>
                    <button onclick="openStatusModal(<?= $order['id'] ?>, '<?= $order['status'] ?>')" 
                            class="btn btn-primary" 
                            style="width: 100%; margin-top: 20px;">
                        Update Status Pesanan
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h2>Update Status Pesanan</h2>
            <form method="POST" action="orders.php">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                
                <div class="form-group">
                    <label>Status Baru</label>
                    <select name="status" required>
                        <option value="processing">Processing - Sedang Diproses</option>
                        <option value="shipped">Shipped - Dalam Pengiriman</option>
                        <option value="delivered">Delivered - Terkirim</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi/Keterangan</label>
                    <textarea name="description" rows="3" required placeholder="Contoh: Pesanan sudah dikemas dan siap dikirim"></textarea>
                </div>
                
                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
            </form>
        </div>
    </div>

    <script>
        function openStatusModal(orderId, currentStatus) {
            document.getElementById('statusModal').style.display = 'block';
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>