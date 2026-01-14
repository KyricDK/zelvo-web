<?php
require_once '../includes/config.php';

$order_number = isset($_GET['order']) ? sanitize($_GET['order']) : '';

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, p.payment_method, p.status as payment_status, p.id as payment_id, 
           p.transaction_id, p.payment_proof, p.payment_proof_uploaded_at
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.order_number = :order_number
");
$stmt->execute([':order_number' => $order_number]);
$order = $stmt->fetch();

if (!$order) {
    redirect('index.php');
}

// Handle payment proof upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $errors = [];
    
    // Validate file
    $file = $_FILES['payment_proof'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Error upload file";
    } elseif (!in_array($ext, $allowed)) {
        $errors[] = "File harus berupa gambar (JPG, PNG, GIF) atau PDF";
    } elseif ($file['size'] > 5000000) { // 5MB
        $errors[] = "File maksimal 5MB";
    }
    
    if (empty($errors)) {
        try {
            // Generate unique filename
            $new_filename = 'payment_' . $order['id'] . '_' . time() . '.' . $ext;
            $upload_path = 'payment_proofs/' . $new_filename;

if (!file_exists('payment_proofs')) {
    mkdir('payment_proofs', 0755, true);
}
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Update database
                $stmt = $pdo->prepare("
                    UPDATE payments 
                    SET payment_proof = :filename,
                        payment_proof_uploaded_at = NOW(),
                        status = 'pending_verification'
                    WHERE id = :payment_id
                ");
                $stmt->execute([
                    ':filename' => $new_filename,
                    ':payment_id' => $order['payment_id']
                ]);
                
                // Update order status
                $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = :id");
                $stmt->execute([':id' => $order['id']]);
                
                // Add tracking
                $stmt = $pdo->prepare("
                    INSERT INTO order_tracking (order_id, status, description)
                    VALUES (:order_id, 'paid', 'Bukti pembayaran telah diupload, menunggu verifikasi admin')
                ");
                $stmt->execute([':order_id' => $order['id']]);
                
                $_SESSION['success'] = "Bukti pembayaran berhasil diupload! Pesanan Anda akan diproses setelah verifikasi.";
                redirect("order_status.php?order=$order_number");
            } else {
                $errors[] = "Gagal mengupload file";
            }
        } catch (Exception $e) {
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Get payment method details
$payment_info = [];
switch ($order['payment_method']) {
    case 'bank_transfer':
        $payment_info = [
            'title' => 'Transfer Bank',
            'icon' => '🏦',
            'banks' => [
                ['name' => 'BCA', 'account' => '1234567890', 'holder' => 'PT Zelvo Indonesia'],
                ['name' => 'Mandiri', 'account' => '0987654321', 'holder' => 'PT Zelvo Indonesia'],
                ['name' => 'BNI', 'account' => '5556667778', 'holder' => 'PT Zelvo Indonesia']
            ]
        ];
        break;
    case 'credit_card':
        $payment_info = ['title' => 'Kartu Kredit', 'icon' => '💳'];
        break;
    case 'e_wallet':
        $payment_info = ['title' => 'E-Wallet', 'icon' => '📱'];
        break;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .payment-page {
            padding: 40px 0;
            background: #f8f9fa;
            min-height: 100vh;
        }
        .payment-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .payment-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .payment-header h1 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .order-number {
            color: #667eea;
            font-weight: 600;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .payment-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .payment-card h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .bank-account {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        .bank-account strong {
            font-size: 18px;
            color: #667eea;
            display: block;
            margin-bottom: 10px;
        }
        .bank-account p {
            margin: 5px 0;
            color: #2c3e50;
        }
        .account-number {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
            font-family: 'Courier New', monospace;
        }
        .upload-section {
            background: #fff3cd;
            border: 2px dashed #f39c12;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-top: 20px;
        }
        .upload-section h3 {
            color: #f39c12;
            margin-bottom: 15px;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            margin: 20px 0;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        .file-input-label {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
            font-weight: 600;
        }
        .file-input-label:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .file-preview {
            margin-top: 15px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            display: none;
        }
        .file-preview.show {
            display: block;
        }
        .instructions {
            background: #e8f4fd;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #3498db;
            margin-top: 20px;
        }
        .instructions h3 {
            color: #3498db;
            margin-bottom: 15px;
        }
        .instructions ol {
            margin-left: 20px;
        }
        .instructions li {
            margin: 10px 0;
            color: #2c3e50;
        }
        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .summary-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 18px;
            color: #667eea;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 2px solid #667eea;
        }
        .proof-uploaded {
            background: #d4edda;
            border: 2px solid #28a745;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-top: 20px;
        }
        .proof-uploaded h3 {
            color: #28a745;
            margin-bottom: 10px;
        }
        @media (max-width: 768px) {
            .payment-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="payment-page">
        <div class="container">
            <div class="payment-container">
                <!-- Header -->
                <div class="payment-header">
                    <h1>💳 Pembayaran Pesanan</h1>
                    <p>No. Pesanan: <span class="order-number"><?= htmlspecialchars($order['order_number']) ?></span></p>
                </div>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p>⚠️ <?= $error ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="payment-grid">
                    <!-- Payment Instructions -->
                    <div>
                        <div class="payment-card">
                            <h2><?= $payment_info['icon'] ?> <?= $payment_info['title'] ?></h2>
                            
                            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                                <p style="margin-bottom: 20px;">Silakan transfer ke salah satu rekening berikut:</p>
                                <?php foreach ($payment_info['banks'] as $bank): ?>
                                <div class="bank-account">
                                    <strong><?= $bank['name'] ?></strong>
                                    <p class="account-number"><?= $bank['account'] ?></p>
                                    <p>a.n. <?= $bank['holder'] ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Metode pembayaran ini sedang dalam pengembangan.</p>
                            <?php endif; ?>
                        </div>

                        <div class="instructions">
                            <h3>📋 Instruksi Pembayaran</h3>
                            <ol>
                                <li>Transfer sesuai dengan <strong>jumlah yang tertera</strong></li>
                                <li>Pastikan nominal transfer <strong>tepat</strong> hingga 3 digit terakhir</li>
                                <li>Simpan <strong>bukti transfer</strong> Anda</li>
                                <li><strong>Upload bukti transfer</strong> pada form di samping</li>
                                <li>Pesanan akan diproses setelah pembayaran <strong>diverifikasi</strong></li>
                            </ol>
                        </div>
                    </div>

                    <!-- Upload Section -->
                    <div>
                        <div class="payment-card">
                            <h2>📤 Upload Bukti Pembayaran</h2>
                            <div class="order-summary">
                                <div class="summary-row">
                                    <span>Total Pembayaran:</span>
                                    <strong><?= formatRupiah($order['total_amount']) ?></strong>
                                </div>
                            </div>

                            <?php if ($order['payment_proof']): ?>
                                <!-- Already uploaded -->
                                <div class="proof-uploaded">
                                    <h3>✅ Bukti Pembayaran Sudah Diupload</h3>
                                    <p>Uploaded: <?= date('d M Y, H:i', strtotime($order['payment_proof_uploaded_at'])) ?></p>
                                    <p style="margin-top: 10px;">Status: <strong>Menunggu Verifikasi</strong></p>
                                    <img src="payment_proofs/<?= htmlspecialchars($order['payment_proof']) ?>"
                                         alt="Bukti Pembayaran"
                                         style="max-width: 100%; margin-top: 15px; border-radius: 8px; border: 2px solid #28a745;">
                                </div>
                            <?php else: ?>
                                <!-- Upload form -->
                                <div class="upload-section">
                                    <h3>📸 Upload Bukti Transfer</h3>
                                    <p>Format: JPG, PNG, GIF, atau PDF (Max 5MB)</p>
                                    
                                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                                        <div class="file-input-wrapper">
                                            <input type="file" 
                                                   name="payment_proof" 
                                                   id="payment_proof" 
                                                   accept="image/*,.pdf"
                                                   required
                                                   onchange="previewFile(this)">
                                            <label for="payment_proof" class="file-input-label">
                                                📁 Pilih File Bukti Transfer
                                            </label>
                                        </div>
                                        
                                        <div id="filePreview" class="file-preview"></div>
                                        
                                        <button type="submit" class="btn btn-primary" style="margin-top: 20px;">
                                            ✅ Upload & Konfirmasi Pembayaran
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="text-align: center; margin-top: 20px;">
                            <a href="order_status.php?order=<?= $order['order_number'] ?>" class="btn btn-secondary">
                                📦 Lihat Status Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        function previewFile(input) {
            const preview = document.getElementById('filePreview');
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const fileType = file.type;
                    let content = '';
                    
                    if (fileType.startsWith('image/')) {
                        content = `<img src="${e.target.result}" style="max-width: 100%; border-radius: 8px;">`;
                    } else {
                        content = `<p>📄 ${file.name} (${(file.size / 1024).toFixed(2)} KB)</p>`;
                    }
                    
                    preview.innerHTML = `
                        <p style="margin-bottom: 10px;"><strong>Preview:</strong></p>
                        ${content}
                    `;
                    preview.classList.add('show');
                };
                
                reader.readAsDataURL(file);
            }
        }
    </script>
</body>
</html>