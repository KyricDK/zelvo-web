<?php
// Define base URL for public folder
define('PUBLIC_URL', '/zelvo/public/');

// Count cart items
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}
?>
<header>
    <div class="container">
        <div class="header-content">
            <a href="<?= PUBLIC_URL ?>index.php" class="logo">🛍️ ZELVO</a>
            
            <nav>
                <ul>
                    <li><a href="<?= PUBLIC_URL ?>index.php">Home</a></li>
                    <li><a href="<?= PUBLIC_URL ?>store.php">Store</a></li>
                    <li><a href="<?= PUBLIC_URL ?>cart.php" class="cart-icon">
                        🛒 Keranjang
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-count"><?= $cart_count ?></span>
                        <?php endif; ?>
                    </a></li>
                    
                    <!-- Profile Dropdown -->
                    <li class="profile-dropdown">
                        <?php if (isLoggedIn() && isCustomer()): ?>
                            <a href="#" class="profile-trigger">
                                👤 <?= htmlspecialchars($_SESSION['username']) ?>
                            </a>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">
                                    <strong>Welcome!</strong>
                                    <p><?= htmlspecialchars($_SESSION['username']) ?></p>
                                </div>
                                <a href="<?= PUBLIC_URL ?>profile.php" class="dropdown-item">
                                    <span>👤</span> Profil Saya
                                </a>
                                <a href="<?= PUBLIC_URL ?>my_orders.php" class="dropdown-item">
                                    <span>📦</span> Pesanan Saya
                                </a>
                                <div class="dropdown-divider"></div>
                                <a href="<?= PUBLIC_URL ?>logout.php" class="dropdown-item logout">
                                    <span>🚪</span> Logout
                                </a>
                            </div>

                        <?php else: ?>
                            <a href="/zelvo/login.php" class="profile-trigger">
                                👤 Login
                            </a>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</header>

<style>
/* Profile Dropdown */
.profile-dropdown {
    position: relative;
}

.profile-trigger {
    cursor: pointer;
    padding: 8px 16px;
    border-radius: 5px;
    transition: background 0.3s;
}

.profile-trigger:hover {
    background: rgba(102, 126, 234, 0.1);
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 10px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    min-width: 220px;
    z-index: 1000;
}

.profile-dropdown:hover .dropdown-menu {
    display: block;
}

.dropdown-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
}

.dropdown-header strong {
    display: block;
    color: #2c3e50;
    font-size: 14px;
}

.dropdown-header p {
    color: #667eea;
    font-size: 16px;
    font-weight: 600;
    margin-top: 5px;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    color: #2c3e50;
    text-decoration: none;
    transition: all 0.3s;
}

.dropdown-item:hover {
    background: #f8f9fa;
    color: #667eea;
}

.dropdown-item.logout:hover {
    background: #fee;
    color: #e74c3c;
}

.dropdown-item span {
    font-size: 18px;
}

.dropdown-divider {
    height: 1px;
    background: #eee;
    margin: 5px 0;
}
</style>