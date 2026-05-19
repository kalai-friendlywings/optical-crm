<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptiCRM - <?= ucfirst($current_page) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="<?= $theme === 'dark' ? 'dark-mode' : '' ?>" data-theme="<?= $theme ?>">

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-eyeglasses"></i></div>
        <div>
            <div class="brand-name">OptiCRM</div>
            <div class="brand-sub">Optical Shop Manager</div>
        </div>
    </div>
    <hr class="sidebar-divider">
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-link <?= $current_page=='index'?'active':'' ?>">
            <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
        </a>
        <a href="customers.php" class="nav-link <?= $current_page=='customers'?'active':'' ?>">
            <i class="bi bi-people-fill"></i><span>Customers</span>
        </a>
        <a href="prescriptions.php" class="nav-link <?= $current_page=='prescriptions'?'active':'' ?>">
            <i class="bi bi-file-medical-fill"></i><span>Prescriptions</span>
        </a>
        <a href="inventory.php" class="nav-link <?= $current_page=='inventory'?'active':'' ?>">
            <i class="bi bi-box-seam-fill"></i><span>Inventory</span>
        </a>
        <a href="orders.php" class="nav-link <?= $current_page=='orders'?'active':'' ?>">
            <i class="bi bi-cart-fill"></i><span>Orders</span>
        </a>
        <a href="reports.php" class="nav-link <?= $current_page=='reports'?'active':'' ?>">
            <i class="bi bi-bar-chart-line-fill"></i><span>Reports</span>
        </a>
        <a href="appointments.php" class="nav-link <?= $current_page=='appointments'?'active':'' ?>">
            <i class="bi bi-calendar2-check-fill"></i><span>Appointments</span>
        </a>
        <a href="settings.php" class="nav-link <?= $current_page=='settings'?'active':'' ?>">
            <i class="bi bi-gear-fill"></i><span>Settings</span>
        </a>
         <hr class="sidebar-divider my-2">
    </nav>
    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <div class="avatar-sm">A</div>
            <div>
                <div class="fw-600 small">Admin</div>
                <div class="text-muted" style="font-size:11px">Optical Store</div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <button class="btn btn-icon" id="sidebarToggle"><i class="bi bi-list"></i></button>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-muted small"><i class="bi bi-clock me-1"></i><?php date_default_timezone_set('Asia/Kolkata'); echo date('d M Y, h:i A'); ?></span>
        </div>
    </div>
    <div class="page-body">
