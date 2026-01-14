<?php
// Tambahkan ini di baris paling atas
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/config.php';
// ... kode selanjutnya


// Must be logged in as customer
if (!isLoggedIn() || !isCustomer()) {
    $_SESSION['error'] = "Silakan login terlebih dahulu";
    redirect('../login.php');
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Get order details - harus status delivered dan milik customer yang login
$stmt = $pdo->prepare("
    SELECT o.*, 
           DATEDIFF(NOW(), o.updated_at) as days_since_delivery
    FROM orders o
    WHERE o.id = :order_id 
    AND o.customer_email = :email 
    AND o.status = 'delivered'
");
$stmt->execute([
    ':order_id' => $order_id,
    ':email' => $_SESSION['email']
]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error'] = "Pesanan tidak ditemukan atau belum selesai";
    redirect('my_orders.php');
}

// Check if sudah pernah ajukan garansi
$stmt = $pdo->prepare("SELECT id FROM warranty_claims WHERE order_id = :order_id");
$stmt->execute([':order_id' => $order_id]);
if ($stmt->fetch()) {
    $_SESSION['error'] = "Anda sudah mengajukan garansi untuk pesanan ini";
    redirect('my_orders.php');
}

// Check masa garansi (misal 7 hari setelah delivered)
$warranty_days = 7;
if ($order['days_since_delivery'] > $warranty_days) {
    $_SESSION['error'] = "Masa garansi sudah habis (maksimal {$warranty_days} hari setelah barang diterima)";
    redirect('my_orders.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = sanitize($_POST['reason']);
    $refund_method = sanitize($_POST['refund_method']);
    $refund_account_name = sanitize($_POST['refund_account_name']);
    $refund_account_number = sanitize($_POST['refund_account_number']);
    
    $errors = [];
    
    // Validate video upload
    if (!isset($_FILES['video_proof']) || $_FILES['video_proof']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Video bukti wajib diupload";
    } else {
        $file = $_FILES['video_proof'];
        $allowed_video = ['mp4', 'mov', 'avi', 'mkv'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_video)) {
            $errors[] = "File harus berupa video (MP4, MOV, AVI, MKV)";
        } elseif ($file['size'] > 50000000) { // 50MB
            $errors[] = "Ukuran video maksimal 50MB";
        }
    }
    
    // Validate other fields
    if (empty($reason)) $errors[] = "Alasan garansi wajib diisi";
    if (empty($refund_account_name)) $errors[] = "Nama pemilik rekening wajib diisi";
    if (empty($refund_account_number)) $errors[] = "Nomor rekening/e-wallet wajib diisi";
    
    if (empty($errors)) {
        try {
            // Upload video
            $video_name = 'warranty_' . $order_id . '_' . time() . '.' . $ext;
            $upload_path = 'warranty_videos/' . $video_name;
            
            if (!file_exists('warranty_videos')) {
                mkdir('warranty_videos', 0755, true);
            }
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Insert warranty claim
                $stmt = $pdo->prepare("
                    INSERT INTO warranty_claims 
                    (order_id, customer_id, reason, video_proof, refund_method, 
                     refund_account_name, refund_account_number, status)
                    VALUES (:order_id, :customer_id, :reason, :video, :method, :name, :number, 'pending')
                ");
                $stmt->execute([
                    ':order_id' => $order_id,
                    ':customer_id' => $_SESSION['user_id'],
                    ':reason' => $reason,
                    ':video' => $video_name,
                    ':method' => $refund_method,
                    ':name' => $refund_account_name,
                    ':number' => $refund_account_number
                ]);
                
                $_SESSION['success'] = "Klaim garansi berhasil diajukan! Mohon tunggu verifikasi admin.";
                redirect('my_orders.php');
            } else {
                $errors[] = "Gagal mengupload video";
            }
        } catch (Exception $e) {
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
    <title>Ajukan Garansi Pengembalian - Zelvo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .warranty-page {
            padding: 40px 0;
            background: #f8f9fa;
            min-height: 100vh;
        }
        .warranty-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .warranty-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .warranty-card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .info-box {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .info-box h3 {
            color: #f39c12;
            margin-bottom: 15px;
        }
        .info-box ol {
            margin-left: 20px;
        }
        .info-box li {
            margin: 10px 0;
            color: #2c3e50;
        }
        .warning-box {
            background: #fee;
            border-left: 4px solid #e74c3c;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .warning-box strong {
            color: #e74c3c;
        }
        .file-upload-area {
            border: 3px dashed #667eea;
            padding: 40px;
            border-radius: 10px;
            text-align: center;
            background: #f8f9ff;
            margin: 20px 0;
        }
        .file-upload-area input[type="file"] {
            display: none;
        }
        .file-upload-label {
            background: #667eea;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
        }
        .file-upload-label:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .file-preview {
            margin-top: 20px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            display: none;
        }
        .file-preview.show {
            display: block;
        }
        .refund-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        .refund-option {
            border: 2px solid #e0e0e0;
            padding: 20px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .refund-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .refund-option input[type="radio"] {
            display: none;
        }
        .refund-option input[type="radio"]:checked + label {
            color: #667eea;
            font-weight: bold;
        }
        .refund-option.selected {
            border-color: #667eea;
            background: #f8f9ff;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="warranty-page">
        <div class="container">
            <div class="warranty-container">
                <!-- Header -->
                <div class="warranty-card">
                    <h2>🛡️ Ajukan Garansi Pengembalian Uang</h2>
                    <p>Pesanan: <strong><?= htmlspecialchars($order['order_number']) ?></strong></p>
                    <p>Masa garansi: <strong><?= $warranty_days ?> hari</strong> sejak barang diterima</p>
                    <p>Sisa waktu: <strong><?= max(0, $warranty_days - $order['days_since_delivery']) ?> hari</strong></p>
                </div>

                <!-- Instructions -->
                <div class="warranty-card">
                    <div class="info-box">
                        <h3>📋 PANDUAN WAJIB SEBELUM MENGAJUKAN GARANSI</h3>
                        <ol>
                            <li><strong>Rekam video UNBOXING</strong> dari awal membuka paket hingga produk terlihat jelas</li>
                            <li><strong>Tunjukkan kondisi fisik</strong> paket (apakah ada kerusakan pada kardus, plastik bubble, dll)</li>
                            <li><strong>Tunjukkan kerusakan produk</strong> secara detail dan jelas</li>
                            <li><strong>Video harus jelas</strong> dan tidak boleh terputus-putus</li>
                            <li><strong>Durasi video minimal 30 detik</strong>, maksimal 2 menit</li>
                            <li><strong>Format video:</strong> MP4, MOV, AVI, atau MKV (Max 50MB)</li>
                        </ol>
                    </div>

                    <div class="warning-box">
                        <strong>⚠️ PENTING!</strong> Klaim garansi tanpa video unboxing yang jelas akan otomatis DITOLAK. 
                        Video harus membuktikan bahwa kerusakan terjadi sebelum/saat pengiriman, bukan karena kesalahan pemakaian.
                    </div>
                </div>

                <!-- Form -->
                <div class="warranty-card">
                    <h2>📝 Form Pengajuan Garansi</h2>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <p>⚠️ <?= $error ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="warrantyForm">
                        <!-- Alasan -->
                        <div class="form-group">
                            <label for="reason">Alasan Pengajuan Garansi *</label>
                            <textarea id="reason" 
                                      name="reason" 
                                      rows="5" 
                                      required
                                      placeholder="Jelaskan secara detail kerusakan yang terjadi, kapan ditemukan, dan kondisi saat menerima paket..."></textarea>
                            <small>Jelaskan dengan detail agar proses verifikasi lebih cepat</small>
                        </div>

                        <!-- Upload Video -->
                        <div class="form-group">
                            <label>Video Bukti Kerusakan *</label>
                            <div class="file-upload-area">
                                <h3>🎥 Upload Video Unboxing</h3>
                                <p>Klik tombol di bawah untuk memilih video</p>
                                <input type="file" 
                                       id="video_proof" 
                                       name="video_proof" 
                                       accept="video/*"
                                       required
                                       onchange="previewVideo(this)">
                                <label for="video_proof" class="file-upload-label">
                                    📁 Pilih Video (Max 50MB)
                                </label>
                                <div id="videoPreview" class="file-preview"></div>
                            </div>
                        </div>

                        <!-- Metode Pengembalian -->
                        <div class="form-group">
                            <label>Metode Pengembalian Uang *</label>
                            <div class="refund-options">
                                <div class="refund-option" onclick="selectRefund('bank_transfer')">
                                    <input type="radio" 
                                           name="refund_method" 
                                           id="bank_transfer" 
                                           value="bank_transfer" 
                                           checked>
                                    <label for="bank_transfer">
                                        <h3>🏦 Transfer Bank</h3>
                                        <p>BCA, Mandiri, BNI, BRI, dll</p>
                                    </label>
                                </div>

                                <div class="refund-option" onclick="selectRefund('e_wallet')">
                                    <input type="radio" 
                                           name="refund_method" 
                                           id="e_wallet" 
                                           value="e_wallet">
                                    <label for="e_wallet">
                                        <h3>📱 E-Wallet</h3>
                                        <p>GoPay, OVO, DANA, ShopeePay</p>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Rekening -->
                        <div class="form-group">
                            <label for="refund_account_name">Nama Pemilik Rekening/E-Wallet *</label>
                            <input type="text" 
                                   id="refund_account_name" 
                                   name="refund_account_name" 
                                   required
                                   placeholder="Nama sesuai rekening/e-wallet">
                        </div>

                        <div class="form-group">
                            <label for="refund_account_number">Nomor Rekening/E-Wallet *</label>
                            <input type="text" 
                                   id="refund_account_number" 
                                   name="refund_account_number" 
                                   required
                                   placeholder="Contoh: 1234567890">
                            <small id="refund_hint">Masukkan nomor rekening bank</small>
                        </div>

                        <!-- Submit -->
                        <button type="submit" class="btn btn-primary btn-block">
                            ✅ Ajukan Garansi Pengembalian
                        </button>
                        <a href="my_orders.php" class="btn btn-secondary btn-block" style="margin-top: 10px;">
                            ← Kembali
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        function previewVideo(input) {
            const preview = document.getElementById('videoPreview');
            const file = input.files[0];
            
            if (file) {
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                
                if (fileSize > 50) {
                    alert('Ukuran video terlalu besar! Maksimal 50MB');
                    input.value = '';
                    return;
                }
                
                preview.innerHTML = `
                    <p style="color: #28a745;"><strong>✅ Video berhasil dipilih!</strong></p>
                    <p>📄 ${file.name}</p>
                    <p>📊 Ukuran: ${fileSize} MB</p>
                `;
                preview.classList.add('show');
            }
        }

        function selectRefund(method) {
            document.querySelectorAll('.refund-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            if (method === 'bank_transfer') {
                document.getElementById('bank_transfer').checked = true;
                document.getElementById('refund_hint').textContent = 'Masukkan nomor rekening bank';
                document.querySelector('.refund-option:first-child').classList.add('selected');
            } else {
                document.getElementById('e_wallet').checked = true;
                document.getElementById('refund_hint').textContent = 'Masukkan nomor HP e-wallet (contoh: 08123456789)';
                document.querySelector('.refund-option:last-child').classList.add('selected');
            }
        }

        // Set initial selected
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.refund-option:first-child').classList.add('selected');
        });
    </script>
</body>
</html>