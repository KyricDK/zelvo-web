<?php
require_once '../includes/config.php';
requireLogin();

if (!isAdmin()) {
    redirect('dashboard.php');
}

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['process_claim'])) {
        $claim_id = (int)$_POST['claim_id'];
        $action = sanitize($_POST['action']); // approve or reject
        $admin_notes = sanitize($_POST['admin_notes']);
        
        try {
            $status = $action === 'approve' ? 'approved' : 'rejected';
            
            $stmt = $pdo->prepare("
                UPDATE warranty_claims 
                SET status = :status, 
                    admin_notes = :notes,
                    processed_by = :admin_id,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $status,
                ':notes' => $admin_notes,
                ':admin_id' => $_SESSION['user_id'],
                ':id' => $claim_id
            ]);
            
            if ($action === 'approve') {
                $_SESSION['success'] = "Klaim garansi DISETUJUI. Silakan proses refund ke customer.";
            } else {
                $_SESSION['success'] = "Klaim garansi DITOLAK.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal memproses: " . $e->getMessage();
        }
        
        redirect('warranty_claims.php');
    }
    
    if (isset($_POST['mark_completed'])) {
        $claim_id = (int)$_POST['claim_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE warranty_claims SET status = 'completed' WHERE id = :id");
            $stmt->execute([':id' => $claim_id]);
            $_SESSION['success'] = "Garansi ditandai sebagai selesai diproses.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Gagal update: " . $e->getMessage();
        }
        
        redirect('warranty_claims.php');
    }
}

// Get all warranty claims
$stmt = $pdo->query("
    SELECT 
        wc.*,
        o.order_number,
        o.total_amount,
        c.username as customer_username,
        c.email as customer_email,
        u.full_name as processed_by_name
    FROM warranty_claims wc
    JOIN orders o ON wc.order_id = o.id
    JOIN customers c ON wc.customer_id = c.id
    LEFT JOIN users u ON wc.processed_by = u.id
    ORDER BY 
        CASE wc.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2
            WHEN 'rejected' THEN 3
            WHEN 'completed' THEN 4
        END,
        wc.created_at DESC
");
$claims = $stmt->fetchAll();

$status_badges = [
    'pending' => ['color' => 'warning', 'label' => 'Menunggu Verifikasi'],
    'approved' => ['color' => 'success', 'label' => 'Disetujui'],
    'rejected' => ['color' => 'danger', 'label' => 'Ditolak'],
    'completed' => ['color' => 'info', 'label' => 'Selesai']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Garansi - Zelvo Admin</title>
    <link rel="stylesheet" href="../public/css/admin.css">
    <style>
        .video-thumb {
            width: 80px;
            height: 60px;
            background: #000;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            font-size: 24px;
            transition: transform 0.3s;
        }
        .video-thumb:hover {
            transform: scale(1.1);
        }
        .badge-pending {
            background: #fff3cd;
            color: #856404;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="content-header">
                <h1>🛡️ Kelola Klaim Garansi</h1>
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

            <!-- Claims Table -->
            <div class="data-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th>Order</th>
                                <th>Jumlah Refund</th>
                                <th>Video</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($claims)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">Belum ada klaim garansi</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($claims as $claim): ?>
                                <tr>
                                    <td><?= $claim['id'] ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($claim['created_at'])) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($claim['customer_username']) ?></strong><br>
                                        <small><?= htmlspecialchars($claim['customer_email']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($claim['order_number']) ?></td>
                                    <td><strong><?= formatRupiah($claim['total_amount']) ?></strong></td>
                                    <td>
                                        <div class="video-thumb" onclick="viewClaim(<?= htmlspecialchars(json_encode($claim)) ?>)">
                                            ▶️
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $status_badges[$claim['status']]['color'] ?> <?= $claim['status'] === 'pending' ? 'badge-pending' : '' ?>">
                                            <?= $status_badges[$claim['status']]['label'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="viewClaim(<?= htmlspecialchars(json_encode($claim)) ?>)" 
                                                class="btn btn-sm btn-info">
                                            👁️ Detail
                                        </button>
                                        <?php if ($claim['status'] === 'approved'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="claim_id" value="<?= $claim['id'] ?>">
                                            <button type="submit" 
                                                    name="mark_completed" 
                                                    class="btn btn-sm btn-success"
                                                    onclick="return confirm('Tandai sebagai selesai diproses?')">
                                                ✅ Selesai
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-info">
                <p>Total: <?= count($claims) ?> klaim garansi</p>
            </div>
        </main>
    </div>

    <!-- Claim Detail Modal -->
    <div id="claimModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Detail Klaim Garansi</h2>
            <div id="claimContent"></div>
        </div>
    </div>

    <script>
        function viewClaim(claim) {
            const content = document.getElementById('claimContent');
            
            const statusBadges = {
                'pending': 'badge-warning',
                'approved': 'badge-success',
                'rejected': 'badge-danger',
                'completed': 'badge-info'
            };
            
            let html = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <h3>Informasi Klaim</h3>
                        <p><strong>ID Klaim:</strong> #${claim.id}</p>
                        <p><strong>Order:</strong> ${claim.order_number}</p>
                        <p><strong>Customer:</strong> ${claim.customer_username}</p>
                        <p><strong>Email:</strong> ${claim.customer_email}</p>
                        <p><strong>Tanggal:</strong> ${new Date(claim.created_at).toLocaleString('id-ID')}</p>
                        <p><strong>Status:</strong> <span class="badge ${statusBadges[claim.status]}">${claim.status.toUpperCase()}</span></p>
                    </div>
                    <div>
                        <h3>Informasi Refund</h3>
                        <p><strong>Jumlah:</strong> ${formatRupiah(claim.total_amount)}</p>
                        <p><strong>Metode:</strong> ${claim.refund_method === 'bank_transfer' ? '🏦 Bank Transfer' : '📱 E-Wallet'}</p>
                        <p><strong>Nama Penerima:</strong> ${claim.refund_account_name}</p>
                        <p><strong>Nomor:</strong> ${claim.refund_account_number}</p>
                    </div>
                </div>
                
                <h3>Alasan Garansi</h3>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">${claim.reason}</p>
                
                <h3>Video Bukti Kerusakan</h3>
                <video controls style="width: 100%; max-height: 400px; border-radius: 8px; background: #000;">
                    <source src="../public/warranty_videos/${claim.video_proof}" type="video/mp4">
                    Browser Anda tidak mendukung video.
                </video>
            `;
            
            if (claim.status === 'pending') {
                html += `
                    <form method="POST" style="margin-top: 20px;">
                        <input type="hidden" name="claim_id" value="${claim.id}">
                        <div class="form-group">
                            <label>Catatan Admin</label>
                            <textarea name="admin_notes" rows="3" required placeholder="Berikan alasan approve/reject..."></textarea>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" name="process_claim" value="approve" 
                                    onclick="this.form.action.value='approve'; return confirm('SETUJUI klaim ini?')"
                                    class="btn btn-success">
                                ✅ APPROVE - Setujui Garansi
                            </button>
                            <button type="submit" name="process_claim" value="reject"
                                    onclick="this.form.action.value='reject'; return confirm('TOLAK klaim ini?')"
                                    class="btn btn-danger">
                                ❌ REJECT - Tolak Garansi
                            </button>
                        </div>
                        <input type="hidden" name="action" id="actionInput">
                    </form>
                `;
            } else if (claim.admin_notes) {
                html += `
                    <h3>Catatan Admin</h3>
                    <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">${claim.admin_notes}</p>
                    ${claim.processed_by_name ? `<p><small>Diproses oleh: ${claim.processed_by_name}</small></p>` : ''}
                `;
            }
            
            content.innerHTML = html;
            document.getElementById('claimModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('claimModal').style.display = 'none';
        }
        
        function formatRupiah(number) {
            return 'Rp ' + number.toLocaleString('id-ID');
        }
        
        window.onclick = function(event) {
            if (event.target.id === 'claimModal') {
                closeModal();
            }
        }
        
        // Set action value before submit
        document.addEventListener('submit', function(e) {
            if (e.target.querySelector('[name="process_claim"]')) {
                const actionBtn = e.submitter;
                const actionInput = e.target.querySelector('#actionInput');
                if (actionInput && actionBtn) {
                    actionInput.value = actionBtn.value;
                }
            }
        });
    </script>
</body>
</html>