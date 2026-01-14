<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h2>🛍️ ZELVO</h2>
        <p class="user-role"><?= strtoupper($_SESSION['role']) ?></p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        
        <?php if (isAdmin()): ?>
        <a href="products.php" class="nav-item <?= in_array($current_page, ['products.php', 'product_form.php', 'products_variant.php']) ? 'active' : '' ?>">
            <span class="nav-icon">📦</span>
            <span>Produk</span>
        </a>
        
        <a href="categories.php" class="nav-item <?= $current_page == 'categories.php' ? 'active' : '' ?>">
            <span class="nav-icon">🏷️</span>
            <span>Kategori</span>
        </a>
        
        <a href="employees.php" class="nav-item <?= $current_page == 'employees.php' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span>
            <span>Karyawan</span>
        </a>
        <?php endif; ?>
        
        <a href="logout.php" class="nav-item">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </nav>
</aside>