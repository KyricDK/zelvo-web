<?php
require_once '../includes/config.php';
requireLogin();

if (!isCashier() && !isAdmin()) {
    redirect('dashboard.php');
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
    die("Order tidak ditemukan");
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, pv.variant_name, pv.sku, p.name as product_name, p.brand
    FROM order_items oi
    JOIN product_variants pv ON oi.product_variant_id = pv.id
    JOIN products p ON pv.product_id = p.id
    WHERE oi.order_id = :order_id
");
$stmt->execute([':order_id' => $order_id]);
$order_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pesanan - <?= htmlspecialchars($order['order_number']) ?></title>
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 20px; }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', Courier, monospace;
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .receipt {
            background: white;
            border: 3px solid #000;
            padding: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px double #000;
            padding-bottom: 20px;
        }
        
        .header h1 {
            font-size: 36px;
            margin: 0 0 10px 0;
            letter-spacing: 2px;
        }
        
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        
        .header h2 {
            margin-top: 20px;
            font-size: 20px;
            letter-spacing: 3px;
        }
        
        .section {
            margin: 25px 0;
        }
        
        .section-title {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            letter-spacing: 1px;
        }
        
        .info-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px dashed #ccc;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .label {
            font-weight: bold;
            width: 180px;
            flex-shrink: 0;
        }
        
        .value {
            flex: 1;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        table th, table td {
            border: 1px solid #000;
            padding: 10px;
            text-align: left;
        }
        
        table th {
            background: #000;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .total-box {
            margin-top: 20px;
            padding: 15px;
            background: #000;
            color: white;
            font-size: 18px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            border-top: 3px double #000;
            padding-top: 20px;
        }
        
        .footer p {
            margin: 8px 0;
        }
        
        .btn-container {
            text-align: center;
            margin: 30px 0;
        }
        
        .btn {
            background: #667eea;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            margin: 0 10px;
            font-family: Arial, sans-serif;
        }
        
        .btn:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <h1>🛍️ ZELVO</h1>
            <p>TOKO SMARTPHONE TERPERCAYA</p>
            <p>Telp: (021) 1234-5678 | Email: info@zelvo.com</p>
            <p>Website: www.zelvo.com</p>
            <h2>═══ STRUK PEMBAYARAN ═══</h2>
        </div>

        <!-- Order Info -->
        <div class="section">
            <div class="section-title">INFORMASI PESANAN</div>
            <div class="info-row">
                <div class="label">No. Pesanan:</div>
                <div class="value"><?= htmlspecialchars($order['order_number']) ?></div>
            </div>
            <div class="info-row">
                <div class="label">Tanggal:</div>
                <div class="value"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?> WIB</div>
            </div>
            <div class="info-row">
                <div class="label">Status:</div>
                <div class="value"><?= strtoupper($order['status']) ?></div>
            </div>
            <div class="info-row">
                <div class="label">Metode Pembayaran:</div>
                <div class="value"><?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></div>
            </div>
            <?php if ($order['transaction_id']): ?>
            <div class="info-row">
                <div class="label">ID Transaksi:</div>
                <div class="value"><?= htmlspecialchars($order['transaction_id']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($order['processed_by_name']): ?>
            <div class="info-row">
                <div class="label">Diproses Oleh:</div>
                <div class="value"><?= htmlspecialchars($order['processed_by_name']) ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Customer Info -->
        <div class="section">
            <div class="section-title">INFORMASI CUSTOMER</div>
            <div class="info-row">
                <div class="label">Nama:</div>
                <div class="value"><?= htmlspecialchars($order['customer_name']) ?></div>
            </div>
            <div class="info-row">
                <div class="label">Email:</div>
                <div class="value"><?= htmlspecialchars($order['customer_email']) ?></div>
            </div>
            <div class="info-row">
                <div class="label">Telepon:</div>
                <div class="value"><?= htmlspecialchars($order['customer_phone']) ?></div>
            </div>
            <div class="info-row">
                <div class="label">Alamat Pengiriman:</div>
                <div class="value"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="section">
            <div class="section-title">DETAIL PESANAN</div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50%;">PRODUK</th>
                        <th style="width: 10%;">QTY</th>
                        <th style="width: 20%;">HARGA</th>
                        <th style="width: 20%;">SUBTOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_items as $item): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($item['product_name']) ?></strong><br>
                            <small><?= htmlspecialchars($item['variant_name']) ?></small><br>
                            <small>SKU: <?= htmlspecialchars($item['sku']) ?></small>
                        </td>
                        <td class="text-center"><?= $item['quantity'] ?></td>
                        <td class="text-right"><?= formatRupiah($item['price']) ?></td>
                        <td class="text-right"><strong><?= formatRupiah($item['subtotal']) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="total-box">
                <span>TOTAL PEMBAYARAN:</span>
                <span><?= formatRupiah($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>═══════════════════════════</strong></p>
            <p><strong>TERIMA KASIH TELAH BERBELANJA DI ZELVO!</strong></p>
            <p>Barang yang sudah dibeli tidak dapat dikembalikan</p>
            <p>Untuk informasi lebih lanjut hubungi customer service</p>
            <p><strong>═══════════════════════════</strong></p>
            <p style="margin-top: 20px; font-size: 11px;">
                Dicetak pada: <?= date('d F Y, H:i:s') ?> WIB
            </p>
        </div>
    </div>

    <!-- Print Buttons -->
    <div class="btn-container no-print">
        <button onclick="window.print()" class="btn">
            🖨️ PRINT STRUK
        </button>
        <button onclick="window.close()" class="btn btn-secondary">
            ← KEMBALI
        </button>
    </div>

    <script>
        // Auto print on load (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>