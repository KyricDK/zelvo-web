<?php
require_once '../includes/config.php';
requireLogin();

if (!isCashier() && !isAdmin()) {
    redirect('../admin/dashboard.php');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = sanitize($_POST['status']);
    $description = sanitize($_POST['description']);
    
    try {
        $pdo->beginTransaction();
        
        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = :status, processed_by = :user_id WHERE id = :id");
        $stmt->execute([
            ':status' => $new_status,
            ':user_id' => $_SESSION['user_id'],
            ':id' => $order_id
        ]);
        
        // Add tracking
        $stmt = $pdo->prepare("
            INSERT INTO order_tracking (order_id, status, description)
            VALUES (:order_id, :status, :description)
        ");
        $stmt->execute([
            ':order_id' => $order_id,
            ':status' => $new_status,
            ':description' => $description
        ]);
        
        $pdo->commit();
        $_SESSION['success'] = "Status pesanan berhasil diupdate!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal update status: " . $e->getMessage();
    }
    
    redirect('orders.php');
}

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_payment'])) {
    $payment_id = (int)$_POST['payment_id'];
    $order_id = (int)$_POST['order_id'];
    $action = sanitize($_POST['action']); // approve or reject
    
    try {
        $pdo->beginTransaction();
        
        if ($action === 'approve') {
            // Approve payment
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET status = 'success', 
                    verified_by = :user_id,
                    verified_at = NOW()
                WHERE id = :payment_id
            ");
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':payment_id' => $payment_id
            ]);
            
            // Update order to processing
            $stmt = $pdo->prepare("UPDATE orders SET status = 'processing' WHERE id = :id");
            $stmt->execute([':id' => $order_id]);
            
            // Add tracking
            $stmt = $pdo->prepare("
                INSERT INTO order_tracking (order_id, status, description)
                VALUES (:order_id, 'processing', 'Pembayaran telah diverifikasi, pesanan sedang diproses')
            ");
            $stmt->execute([':order_id' => $order_id]);
            
            $_SESSION['success'] = "Pembayaran berhasil diverifikasi! Pesanan akan diproses.";
        } else {
            // Reject payment
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET status = 'failed',
                    verified_by = :user_id,
                    verified_at = NOW()
                WHERE id = :payment_id
            ");
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':payment_id' => $payment_id
            ]);
            
            // Add tracking
            $stmt = $pdo->prepare("
                INSERT INTO order_tracking (order_id, status, description)
                VALUES (:order_id, 'pending', 'Bukti pembayaran ditolak, silakan upload ulang')
            ");
            $stmt->execute([':order_id' => $order_id]);
            
            $_SESSION['error'] = "Pembayaran ditolak. Customer akan diminta upload ulang.";
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal verifikasi: " . $e->getMessage();
    }
    
    redirect('orders.php');
}

// Filter with auto-search
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$query = "
    SELECT o.*, p.payment_method, p.status as payment_status, p.payment_proof, p.id as payment_id,
           u.full_name as processed_by_name
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    LEFT JOIN users u ON o.processed_by = u.id
    WHERE 1=1
";

$conditions = [];
$params = [];

if (!empty($status_filter)) {
    $conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $conditions[] = "(o.order_number LIKE ? OR o.customer_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " ORDER BY 
    CASE WHEN p.status = 'pending_verification' THEN 0 ELSE 1 END,
    o.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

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
    <title>Kelola Pesanan - Kasir</title>
    <link rel="stylesheet" href="../public/css/admin.css">
    <style>
        .badge-verify {
            background: #ff9800;
            color: white;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .proof-preview {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            border: 2px solid #ddd;
            transition: transform 0.3s;
        }
        .proof-preview:hover {
            transform: scale(1.1);
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>Kelola Pesanan</h1>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success'] ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= $_SESSION['error'] ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Auto Search Filter -->
            <div class="filter-box">
                <form method="GET" action="" class="filter-form" id="autoFilterForm">
                    <input type="text" 
                           name="search" 
                           id="searchInput"
                           placeholder="🔍 Cari nomor order atau customer..." 
                           value="<?= htmlspecialchars($search) ?>">
                    
                    <select name="status" id="statusSelect" onchange="autoFilter()">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="paid" <?= $status_filter == 'paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="processing" <?= $status_filter == 'processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="shipped" <?= $status_filter == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="delivered" <?= $status_filter == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    </select>
                    
                    <?php if (!empty($search) || !empty($status_filter)): ?>
                    <a href="orders.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Orders Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. Order</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Bukti Bayar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada pesanan</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                                            <small><?= htmlspecialchars($order['customer_phone']) ?></small>
                                        </div>
                                    </td>
                                    <td><strong><?= formatRupiah($order['total_amount']) ?></strong></td>
                                    <td style="text-align: center;">
                                        <?php if ($order['payment_proof']): ?>
                                            <?php if ($order['payment_status'] === 'pending_verification'): ?>
                                                <span class="badge-verify">⚠️ PERLU VERIFIKASI</span><br>
                                            <?php endif; ?>
                                            <img src="../public/payment_proofs/<?= htmlspecialchars($order['payment_proof']) ?>" 
                                                 alt="Bukti Bayar"
                                                 class="proof-preview"
                                                 onclick="viewProof('<?= htmlspecialchars($order['payment_proof']) ?>', <?= $order['payment_id'] ?>, <?= $order['id'] ?>, '<?= $order['payment_status'] ?>')">
                                        <?php else: ?>
                                            <span style="color: #999;">Belum upload</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $status_badges[$order['status']] ?>">
                                            <?= strtoupper($order['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="order_detail.php?id=<?= $order['id'] ?>" 
                                               class="btn btn-sm btn-info"
                                               title="Detail">
                                                👁️
                                            </a>
                                            <?php if ($order['status'] != 'delivered' && $order['status'] != 'cancelled'): ?>
                                            <button onclick="openStatusModal(<?= $order['id'] ?>, '<?= $order['status'] ?>')" 
                                                    class="btn btn-sm btn-primary"
                                                    title="Update Status">
                                                ✏️
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-info">
                <p>Total: <?= count($orders) ?> pesanan</p>
            </div>
        </main>
    </div>

    <!-- Payment Proof Modal -->
    <div id="proofModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <span class="close" onclick="closeProofModal()">&times;</span>
            <h2>Bukti Pembayaran</h2>
            <div id="proofContent" style="text-align: center; margin: 20px 0;">
                <!-- Will be filled by JavaScript -->
            </div>
            <div id="verifyButtons" style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
                <!-- Will be filled by JavaScript -->
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeStatusModal()">&times;</span>
            <h2>Update Status Pesanan</h2>
            <form method="POST" action="">
                <input type="hidden" name="order_id" id="modal_order_id">
                
                <div class="form-group">
                    <label>Status Baru</label>
                    <select name="status" id="modal_status" required>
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
        let timeout = null;
        const searchInput = document.getElementById('searchInput');
        
        searchInput.addEventListener('keyup', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                document.getElementById('autoFilterForm').submit();
            }, 500);
        });
        
        function autoFilter() {
            document.getElementById('autoFilterForm').submit();
        }
        
        function viewProof(filename, paymentId, orderId, status) {
            const content = document.getElementById('proofContent');
            const buttons = document.getElementById('verifyButtons');
            
            content.innerHTML = `<img src="../public/payment_proofs/${filename}" style="max-width: 100%; border-radius: 8px;">`;
            
            if (status === 'pending_verification') {
                buttons.innerHTML = `
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="payment_id" value="${paymentId}">
                        <input type="hidden" name="order_id" value="${orderId}">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" name="verify_payment" class="btn btn-success" 
                                onclick="return confirm('Setujui pembayaran ini?')">
                            ✅ Approve Pembayaran
                        </button>
                    </form>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="payment_id" value="${paymentId}">
                        <input type="hidden" name="order_id" value="${orderId}">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" name="verify_payment" class="btn btn-danger"
                                onclick="return confirm('Tolak pembayaran ini? Customer harus upload ulang.')">
                            ❌ Reject Pembayaran
                        </button>
                    </form>
                `;
            } else {
                buttons.innerHTML = `<p style="color: #28a745;">✅ Pembayaran sudah diverifikasi</p>`;
            }
            
            document.getElementById('proofModal').style.display = 'block';
        }
        
        function closeProofModal() {
            document.getElementById('proofModal').style.display = 'none';
        }
        
        function openStatusModal(orderId, currentStatus) {
            document.getElementById('modal_order_id').value = orderId;
            document.getElementById('modal_status').value = currentStatus;
            document.getElementById('statusModal').style.display = 'block';
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>