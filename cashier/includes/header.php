<?php
// File: cashier/includes/header.php
?>
<header class="admin-header">
    <div class="header-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
        <h1 class="page-title"></h1>
    </div>
    
    <div class="header-right">
        <div class="user-info">
            <span class="user-name">👤 <?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <span class="user-role-badge">KASIR</span>
        </div>
        <a href="../public/index.php" class="btn btn-sm btn-secondary" target="_blank">
            🌐 Lihat Website
        </a>
        <a href="logout.php" class="btn btn-sm btn-danger">
            Logout
        </a>
    </div>
</header>

<script>
function toggleSidebar() {
    document.querySelector('.admin-sidebar').classList.toggle('collapsed');
    document.querySelector('.admin-content').classList.toggle('expanded');
}
</script>