<?php
require_once '../includes/config.php';

// Must be logged in as customer
if (!isLoggedIn() || !isCustomer()) {
    $_SESSION['error'] = "Silakan login terlebih dahulu untuk melanjutkan checkout";
    $_SESSION['checkout_redirect'] = true;
    redirect('../login.php');
}

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    redirect('cart.php');
}

// Get cart items
$variant_ids = array_keys($_SESSION['cart']);
$placeholders = str_repeat('?,', count($variant_ids) - 1) . '?';

$stmt = $pdo->prepare("
    SELECT pv.*, p.name as product_name, p.brand
    FROM product_variants pv
    JOIN products p ON pv.product_id = p.id
    WHERE pv.id IN ($placeholders)
");
$stmt->execute($variant_ids);

$cart_items = [];
$total = 0;

while ($item = $stmt->fetch()) {
    $quantity = $_SESSION['cart'][$item['id']];
    $subtotal = $item['price'] * $quantity;
    $total += $subtotal;
    
    $cart_items[] = [
        'variant' => $item,
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ];
}

$shipping_cost = $total >= 5000000 ? 0 : 50000;
$grand_total = $total + $shipping_cost;

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = sanitize($_POST['customer_name']);
    $customer_email = $_SESSION['email']; // Pakai email dari session
    $customer_phone = sanitize($_POST['customer_phone']);
    $shipping_address = sanitize($_POST['shipping_address']);
    $payment_method = sanitize($_POST['payment_method']);
    
    // Validate
    $errors = [];
    if (empty($customer_name)) $errors[] = "Nama wajib diisi";
    if (empty($customer_email) || !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid";
    }
    if (empty($customer_phone)) $errors[] = "Nomor telepon wajib diisi";
    if (empty($shipping_address)) $errors[] = "Alamat pengiriman wajib diisi";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Create order
            $order_number = generateOrderNumber();
            $stmt = $pdo->prepare("
                INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, 
                                  shipping_address, total_amount, status)
                VALUES (:order_number, :name, :email, :phone, :address, :total, 'pending')
            ");
            $stmt->execute([
                ':order_number' => $order_number,
                ':name' => $customer_name,
                ':email' => $customer_email,
                ':phone' => $customer_phone,
                ':address' => $shipping_address,
                ':total' => $grand_total
            ]);
            
            $order_id = $pdo->lastInsertId();
            
            // Insert order items
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_variant_id, quantity, price, subtotal)
                VALUES (:order_id, :variant_id, :quantity, :price, :subtotal)
            ");
            
            foreach ($cart_items as $item) {
                $stmt->execute([
                    ':order_id' => $order_id,
                    ':variant_id' => $item['variant']['id'],
                    ':quantity' => $item['quantity'],
                    ':price' => $item['variant']['price'],
                    ':subtotal' => $item['subtotal']
                ]);
            }
            
            // Create payment
            $stmt = $pdo->prepare("
                INSERT INTO payments (order_id, payment_method, amount, status)
                VALUES (:order_id, :method, :amount, 'pending')
            ");
            $stmt->execute([
                ':order_id' => $order_id,
                ':method' => $payment_method,
                ':amount' => $grand_total
            ]);
            
            // Add tracking
            $stmt = $pdo->prepare("
                INSERT INTO order_tracking (order_id, status, description)
                VALUES (:order_id, 'pending', 'Pesanan dibuat, menunggu pembayaran')
            ");
            $stmt->execute([':order_id' => $order_id]);
            
            $pdo->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            
            // Redirect to payment
            redirect("payment.php?order=$order_number");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="checkout-page">
        <div class="container">
            <h1>Checkout</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="checkout-layout">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <form method="POST" action="">
                        <h2>Informasi Pembeli</h2>

<div class="form-group">
    <label for="customer_name">Nama Lengkap *</label>
    <input type="text" id="customer_name" name="customer_name" 
           value="<?= htmlspecialchars($_SESSION['username']) ?>" required>
</div>

<div class="form-group">
    <label for="customer_email">Email *</label>
    <input type="email" id="customer_email" name="customer_email" 
           value="<?= htmlspecialchars($_SESSION['email']) ?>" readonly 
           style="background: #f8f9fa; cursor: not-allowed;">
    <small>Email diambil dari akun Anda</small>
</div>

<div class="form-group">
    <label for="customer_phone">Nomor Telepon *</label>
    <input type="tel" id="customer_phone" name="customer_phone" 
           value="<?= htmlspecialchars($_SESSION['phone']) ?>" required>
</div>

                        <h2>Alamat Pengiriman</h2>
                        
                        <div class="form-group">
                            <label for="shipping_address">Alamat Lengkap *</label>
                            <textarea id="shipping_address" name="shipping_address" rows="4" required></textarea>
                            <small>Mohon sertakan nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, dan kode pos</small>
                        </div>

                        <h2>Metode Pembayaran</h2>
                        
                        <div class="payment-methods">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="bank_transfer" checked>
                                <div class="payment-info">
                                    <strong>Transfer Bank</strong>
                                    <span>BCA, Mandiri, BNI</span>
                                </div>
                            </label>

                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="credit_card">
                                <div class="payment-info">
                                    <strong>Kartu Kredit</strong>
                                    <span>Visa, Mastercard</span>
                                </div>
                            </label>

                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="e_wallet">
                                <div class="payment-info">
                                    <strong>E-Wallet</strong>
                                    <span>GoPay, OVO, DANA</span>
                                </div>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Lanjut ke Pembayaran</button>
                    </form>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h2>Ringkasan Pesanan</h2>
                    
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="order-item">
                            <div class="item-info">
                                <strong><?= htmlspecialchars($item['variant']['product_name']) ?></strong>
                                <span><?= htmlspecialchars($item['variant']['variant_name']) ?></span>
                            </div>
                            <div class="item-price">
                                <span><?= $item['quantity'] ?>x</span>
                                <span><?= formatRupiah($item['subtotal']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span><?= formatRupiah($total) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Ongkos Kirim</span>
                            <span><?= $shipping_cost > 0 ? formatRupiah($shipping_cost) : 'GRATIS' ?></span>
                        </div>
                        <div class="summary-row total">
                            <strong>Total</strong>
                            <strong><?= formatRupiah($grand_total) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>