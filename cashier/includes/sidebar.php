<?php
// File: cashier/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h2>🛍️ ZELVO</h2>
        <p class="user-role">KASIR</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        
        <a href="orders.php" class="nav-item <?= $current_page == 'orders.php' ? 'active' : '' ?>">
            <span class="nav-icon">🛒</span>
            <span>Pesanan</span>
        </a>
        
        <a href="logout.php" class="nav-item">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </nav>
</aside>

