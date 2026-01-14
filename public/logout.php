<?php
require_once '../includes/config.php';

// Destroy all session data
session_unset();
session_destroy();

// Start new session for logout message
session_start();
$_SESSION['success'] = "Anda telah berhasil logout. Sampai jumpa lagi! 👋";

// Redirect to login page
redirect('../login.php');
?>