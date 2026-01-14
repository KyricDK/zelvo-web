<?php
require_once '../includes/config.php';

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $variant_id => $quantity) {
            $quantity = (int)$quantity;
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$variant_id]);
            } else {
                $_SESSION['cart'][$variant_id] = $quantity;
            }
        }
        $_SESSION['success'] = "Keranjang berhasil diupdate!";
        redirect('cart.php');
    }
    
    if (isset($_POST['remove_item'])) {
        $variant_id = (int)$_POST['variant_id'];
        unset($_SESSION['cart'][$variant_id]);
        $_SESSION['success'] = "Item berhasil dihapus!";
        redirect('cart.php');
    }
}

// Get cart items
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $variant_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($variant_ids) - 1) . '?';
    
    $stmt = $pdo->prepare("
        SELECT pv.*, p.name as product_name, p.brand, p.image
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.id
        WHERE pv.id IN ($placeholders)
    ");
    $stmt->execute($variant_ids);
    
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
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .cart-page {
            padding: 40px 0;
            min-height: 80vh;
        }
        
        /* Empty Cart Styling */
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .empty-cart-icon {
            font-size: 120px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        .empty-cart h2 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .empty-cart p {
            color: #7f8c8d;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        /* Cart Table */
        .cart-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .cart-table table {
            width: 100%;
        }
        .cart-table th {
            background: #f8f9fa;
            padding: 20px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
        }
        .cart-table td {
            padding: 20px;
            border-bottom: 1px solid #ecf0f1;
        }
        .cart-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        /* Checkbox */
        .cart-checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        /* Quantity Input */
        .quantity-input {
            width: 80px;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-align: center;
            font-size: 16px;
            transition: border 0.3s;
        }
        .quantity-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        /* Delete Button */
        .btn-remove {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-remove:hover {
            background: #c0392b;
            transform: scale(1.05);
        }
        
        /* Custom Modal */
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-dialog {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: modalSlideIn 0.3s;
        }
        @keyframes modalSlideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        .modal-title {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .modal-message {
            color: #7f8c8d;
            margin-bottom: 30px;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .modal-btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .modal-btn-danger {
            background: #e74c3c;
            color: white;
        }
        .modal-btn-danger:hover {
            background: #c0392b;
        }
        .modal-btn-cancel {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .modal-btn-cancel:hover {
            background: #bdc3c7;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="cart-page">
        <div class="container">
            <h1>Keranjang Belanja</h1>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success'] ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h2>Keranjang Anda Kosong</h2>
                    <p>Sepertinya Anda belum menambahkan produk ke keranjang</p>
                    <a href="store.php" class="btn btn-primary">
                        🛍️ Mulai Belanja Sekarang
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="" id="cartForm">
                    <div class="cart-table">
                        <table>
                            <thead>
                                <tr>
                                    <th><input type="checkbox" class="cart-checkbox" id="selectAll" checked></th>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" 
                                               class="cart-checkbox item-checkbox" 
                                               data-price="<?= $item['subtotal'] ?>"
                                               checked>
                                    </td>
                                    <td class="cart-product">
                                        <img src="images/products/<?= htmlspecialchars($item['variant']['image']) ?>" 
                                             alt="<?= htmlspecialchars($item['variant']['product_name']) ?>"
                                             onerror="this.src='images/no-image.jpg'">
                                        <div class="cart-product-info">
                                            <strong><?= htmlspecialchars($item['variant']['product_name']) ?></strong>
                                            <span><?= htmlspecialchars($item['variant']['variant_name']) ?></span>
                                            <small><?= htmlspecialchars($item['variant']['brand']) ?></small>
                                        </div>
                                    </td>
                                    <td><?= formatRupiah($item['variant']['price']) ?></td>
                                    <td>
                                        <input type="number" 
                                               name="quantity[<?= $item['variant']['id'] ?>]" 
                                               value="<?= $item['quantity'] ?>" 
                                               min="1" 
                                               max="<?= $item['variant']['stock'] ?>"
                                               class="quantity-input"
                                               data-variant-id="<?= $item['variant']['id'] ?>"
                                               data-price="<?= $item['variant']['price'] ?>"
                                               onchange="autoUpdateCart(this)">
                                    </td>
                                    <td><strong class="item-subtotal"><?= formatRupiah($item['subtotal']) ?></strong></td>
                                    <td>
                                        <button type="button" 
                                                class="btn-remove"
                                                onclick="confirmDelete(<?= $item['variant']['id'] ?>)">
                                            🗑️
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>

                <div class="cart-summary">
                    <h3>Ringkasan Belanja</h3>
                    <div class="summary-row">
                        <span>Subtotal (<span id="selectedCount"><?= count($cart_items) ?></span> item)</span>
                        <span id="subtotalAmount"><?= formatRupiah($total) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkir</span>
                        <span id="shippingCost"><?= $total >= 5000000 ? 'GRATIS' : 'Rp 50.000' ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="grandTotal"><?= formatRupiah($total >= 5000000 ? $total : $total + 50000) ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-primary btn-block" id="checkoutBtn">Lanjut ke Checkout</a>
                    <a href="store.php" class="btn btn-secondary btn-block">Lanjut Belanja</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Custom Delete Confirmation Modal -->
    <div id="deleteModal" class="custom-modal">
        <div class="modal-dialog">
            <div class="modal-icon">⚠️</div>
            <h2 class="modal-title">Hapus Item?</h2>
            <p class="modal-message">Apakah Anda yakin ingin menghapus produk ini dari keranjang?</p>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-danger" onclick="deleteItem()">Ya, Hapus</button>
                <button class="modal-btn modal-btn-cancel" onclick="closeDeleteModal()">Batal</button>
            </div>
        </div>
    </div>

    <!-- Hidden form for deletion -->
    <form method="POST" action="" id="deleteForm" style="display: none;">
        <input type="hidden" name="variant_id" id="deleteVariantId">
        <input type="hidden" name="remove_item" value="1">
    </form>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Select All checkbox
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateTotal();
        });

        // Update total when checkbox changes
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateTotal);
        });

        // Calculate selected items total
        function updateTotal() {
            let selectedTotal = 0;
            let selectedCount = 0;
            
            document.querySelectorAll('.item-checkbox:checked').forEach(checkbox => {
                const row = checkbox.closest('tr');
                const quantityInput = row.querySelector('.quantity-input');
                const price = parseFloat(quantityInput.dataset.price);
                const quantity = parseInt(quantityInput.value);
                selectedTotal += price * quantity;
                selectedCount++;
            });
            
            const shippingCost = selectedTotal >= 5000000 ? 0 : 50000;
            const grandTotal = selectedTotal + shippingCost;
            
            document.getElementById('selectedCount').textContent = selectedCount;
            document.getElementById('subtotalAmount').textContent = formatRupiah(selectedTotal);
            document.getElementById('shippingCost').textContent = shippingCost === 0 ? 'GRATIS' : formatRupiah(shippingCost);
            document.getElementById('grandTotal').textContent = formatRupiah(grandTotal);
        }

        // Auto-update cart when quantity changes
        function autoUpdateCart(input) {
            const row = input.closest('tr');
            const price = parseFloat(input.dataset.price);
            const quantity = parseInt(input.value);
            const subtotal = price * quantity;
            
            // Update subtotal display
            row.querySelector('.item-subtotal').textContent = formatRupiah(subtotal);
            
            // Update checkbox data
            const checkbox = row.querySelector('.item-checkbox');
            checkbox.dataset.price = subtotal;
            
            // Recalculate total
            updateTotal();
            
            // Submit form via AJAX to update session
            const formData = new FormData();
            formData.append('quantity[' + input.dataset.variantId + ']', quantity);
            formData.append('update_cart', '1');
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            });
        }

        // Custom delete confirmation
        let deleteVariantIdValue = null;
        
        function confirmDelete(variantId) {
            deleteVariantIdValue = variantId;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function deleteItem() {
            document.getElementById('deleteVariantId').value = deleteVariantIdValue;
            document.getElementById('deleteForm').submit();
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Format Rupiah helper
        function formatRupiah(number) {
            return 'Rp ' + number.toLocaleString('id-ID');
        }
    </script>
</body>
</html>