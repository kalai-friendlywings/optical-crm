<?php
require_once 'includes/db.php';

// Fetch dashboard stats
$total_customers   = $conn->query("SELECT COUNT(*) as c FROM customers")->fetch_assoc()['c'];
$total_orders      = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$revenue           = $conn->query("SELECT COALESCE(SUM(grand_total),0) as r FROM orders WHERE payment_status='Paid'")->fetch_assoc()['r'];
$low_stock         = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock < 5")->fetch_assoc()['c'];
$today_appts       = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE() AND status='Scheduled'")->fetch_assoc()['c'];
$pending_orders    = $conn->query("SELECT COUNT(*) as c FROM orders WHERE order_status IN ('Pending','Processing')")->fetch_assoc()['c'];

// Recent orders
$recent_orders = $conn->query("
    SELECT o.*, c.name as customer_name 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id=c.id 
    ORDER BY o.created_at DESC LIMIT 6
");

// Today's appointments
$today_appointments = $conn->query("
    SELECT a.*, c.name as customer_name, c.phone
    FROM appointments a
    LEFT JOIN customers c ON a.customer_id=c.id
    WHERE a.appointment_date=CURDATE()
    ORDER BY a.appointment_time
");

// Low stock products
$low_products = $conn->query("SELECT * FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5");
$dashboard_customers = $conn->query("SELECT c.id,c.name,c.phone,c.email,COALESCE(SUM(o.grand_total),0) as total_spent,COUNT(o.id) as order_count FROM customers c LEFT JOIN orders o ON o.customer_id=c.id GROUP BY c.id ORDER BY c.created_at DESC LIMIT 10");

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Welcome back! Here's what's happening today.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="appointments.php?add=1" class="btn btn-primary" style="border-radius: 24px; padding: 10px 12px;">
            <i class="bi bi-calendar-plus me-1"></i> New Appointment
        </a>
        <a href="orders.php?add=1" class="btn btn-accent" style="border-radius: 24px; padding: 10px 12px;">
            <i class="bi bi-cart-plus me-1"></i> New Order
        </a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-auto alert-dismissible fade show mb-3">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_GET['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-label">Customers</div>
                <div class="stat-value"><?= $total_customers ?></div>
                <div class="stat-sub">Total registered</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-cart-fill"></i></div>
            <div>
                <div class="stat-label">Orders</div>
                <div class="stat-value"><?= $total_orders ?></div>
                <div class="stat-sub"><?= $pending_orders ?> pending</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-currency-rupee"></i></div>
            <div>
                <div class="stat-label">Revenue</div>
                <div class="stat-value">₹<?= number_format($revenue/1000,1) ?>K</div>
                <div class="stat-sub">Paid orders</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-box-seam-fill"></i></div>
            <div>
                <div class="stat-label">Low Stock</div>
                <div class="stat-value"><?= $low_stock ?></div>
                <div class="stat-sub">Items below 5</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-calendar2-check-fill"></i></div>
            <div>
                <div class="stat-label">Today's Appts</div>
                <div class="stat-value"><?= $today_appts ?></div>
                <div class="stat-sub">Scheduled</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-label">Pending Orders</div>
                <div class="stat-value"><?= $pending_orders ?></div>
                <div class="stat-sub">Need attention</div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex flex-column align-items-center text-center gap-3">
                <span><i class="bi bi-search me-2 text-primary"></i>Quick Customer Search</span>
                <div class="search-bar w-50">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" class="form-control form-control-sm" placeholder="Search customers..." data-table-search="dashboardCustomersTable">
                </div>
            </div>
            <div class="table-wrapper">
                <table class="table" id="dashboardCustomersTable">
                    <thead style=" background: rgba(139, 137, 137, 0.18);">
                        <tr><th>Name</th><th>Phone</th><th>Email</th><th>Orders</th><th>Total Spend</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($dashboard_customers->num_rows === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No customers available yet.</td></tr>
                    <?php else: ?>
                        <?php while($dc = $dashboard_customers->fetch_assoc()): ?>
                        <tr onclick="window.location.href='customer_profile.php?id=<?= $dc['id'] ?>'" style="cursor:pointer">
                            <td class="fw-100"><a href="customer_profile.php?id=<?= $dc['id'] ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($dc['name']) ?></a></td>
                            <td><?= htmlspecialchars($dc['phone'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($dc['email'] ?: '-') ?></td>
                            <td><?= $dc['order_count'] ?></td>
                            <td>₹<?= number_format($dc['total_spent'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart-fill me-2 text-primary"></i>Recent Orders</span>
                <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#ID</th><th>Customer</th><th>Total</th>
                            <th>Payment</th><th>Status</th><th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recent_orders->num_rows === 0): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No orders yet</td></tr>
                    <?php else: ?>
                        <?php while($o = $recent_orders->fetch_assoc()): ?>
                        <tr>
                            <td><span class="fw-100 text-primary-dark">#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></span></td>
                            <td><?= htmlspecialchars($o['customer_name'] ?? 'Walk-in') ?></td>
                            <td class="fw-100">₹<?= number_format($o['grand_total'],2) ?></td>
                            <td>
                                <?php $pc = ['Paid'=>'success','Pending'=>'warning','Partial'=>'info']; ?>
                                <span class="badge bg-<?= $pc[$o['payment_status']] ?? 'secondary' ?>"><?= $o['payment_status'] ?></span>
                            </td>
                            <td><span class="pill pill-<?= strtolower($o['order_status']) ?>"><?= $o['order_status'] ?></span></td>
                            <td class="text-muted small"><?= date('d M y', strtotime($o['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar2-check-fill me-2 text-primary"></i>Today's Schedule</span>
                <a href="appointments.php" class="btn btn-sm btn-primary">All</a>
            </div>
            <div class="card-body p-0">
                <?php if ($today_appointments->num_rows === 0): ?>
                    <div class="text-center text-muted p-4"><i class="bi bi-calendar-x fs-3 d-block mb-2"></i>No appointments today</div>
                <?php else: ?>
                <?php $colors=['blue','amber','green','red']; $ci=0; ?>
                <?php while($a = $today_appointments->fetch_assoc()): ?>
                <div class="d-flex align-items-start gap-3 px-3 py-3 border-bottom">
                    <div class="avatar <?= $colors[$ci%4] ?>"><?= strtoupper(substr($a['customer_name']??'?',0,1)) ?></div>
                    <div class="flex-grow-1">
                        <div class="fw-100"><?= htmlspecialchars($a['customer_name'] ?? 'Unknown') ?></div>
                        <div class="text-muted small"><?= $a['purpose'] ?></div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="text-primary-dark small fw-100"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($a['appointment_time'])) ?></span>
                            <span class="pill pill-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span>
                        </div>
                    </div>
                </div>
                <?php $ci++; endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Low Stock Alert -->
<?php if ($low_products->num_rows > 0): ?>
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Low Stock Alert</span>
        <a href="inventory.php" class="btn btn-sm btn-primary">Manage Inventory</a>
    </div>
    <div class="table-wrapper">
        <table class="table">
            <thead><tr><th>Product</th><th>Category</th><th>Brand</th><th>Stock</th><th>Price</th></tr></thead>
            <tbody>
            <?php while($p = $low_products->fetch_assoc()): ?>
            <tr>
                <td class="fw-100"><?= htmlspecialchars($p['name']) ?></td>
                <td><?= $p['category'] ?></td>
                <td><?= $p['brand'] ?></td>
                <td><span class="badge bg-<?= $p['stock']==0?'danger':'warning' ?>"><?= $p['stock'] ?> left</span></td>
                <td>₹<?= number_format($p['price'],2) ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
