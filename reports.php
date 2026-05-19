<?php
require_once 'includes/db.php';

if (isset($_GET['export'])) {
    $export = sanitize($conn, $_GET['export']);
    $format = isset($_GET['format']) && $_GET['format'] === 'xls' ? 'xls' : 'csv';
    if ($export === 'orders') {
        $result = $conn->query("SELECT o.id, c.name as customer_name, DATE(o.created_at) as order_date, o.grand_total, o.payment_status, o.order_status, o.payment_method, o.notes FROM orders o LEFT JOIN customers c ON c.id=o.customer_id ORDER BY o.created_at DESC");
        $filename = 'orders_export_' . date('Ymd_His') . '.' . $format;
        header('Content-Type: ' . ($format === 'xls' ? 'application/vnd.ms-excel' : 'text/csv'));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Order ID', 'Customer', 'Order Date', 'Amount', 'Payment Status', 'Order Status', 'Payment Method', 'Notes']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($out, [$row['id'], $row['customer_name'], $row['order_date'], $row['grand_total'], $row['payment_status'], $row['order_status'], $row['payment_method'], $row['notes']]);
        }
        fclose($out);
        exit;
    }
    if ($export === 'prescriptions') {
        $result = $conn->query("SELECT p.id, c.name as customer_name, DATE(p.prescription_date) as prescription_date, p.doctor_name, p.right_sph, p.right_cyl, p.right_axis, p.left_sph, p.left_cyl, p.left_axis, p.pd_right, p.pd_left, p.notes FROM prescriptions p LEFT JOIN customers c ON c.id=p.customer_id ORDER BY p.prescription_date DESC");
        $filename = 'prescriptions_export_' . date('Ymd_His') . '.' . $format;
        header('Content-Type: ' . ($format === 'xls' ? 'application/vnd.ms-excel' : 'text/csv'));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Rx ID', 'Customer', 'Prescription Date', 'Doctor', 'Right SPH', 'Right CYL', 'Right AXIS', 'Left SPH', 'Left CYL', 'Left AXIS', 'PD Right', 'PD Left', 'Notes']);
        while ($row = $result->fetch_assoc()) {
            fputcsv($out, [$row['id'], $row['customer_name'], $row['prescription_date'], $row['doctor_name'], $row['right_sph'], $row['right_cyl'], $row['right_axis'], $row['left_sph'], $row['left_cyl'], $row['left_axis'], $row['pd_right'], $row['pd_left'], $row['notes']]);
        }
        fclose($out);
        exit;
    }
}

$yearly = $conn->query("SELECT YEAR(created_at) as year, COUNT(*) as order_count, COALESCE(SUM(grand_total),0) as revenue FROM orders GROUP BY YEAR(created_at) ORDER BY year DESC");
$monthly = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') as period, COALESCE(SUM(grand_total),0) as revenue, COUNT(*) as order_count FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY period ORDER BY period ASC");
$daily = $conn->query("SELECT DATE(created_at) as day, COALESCE(SUM(grand_total),0) as revenue, COUNT(*) as order_count FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) GROUP BY day ORDER BY day DESC");
$customer_summary = $conn->query("SELECT c.id, c.name, c.phone, COALESCE(SUM(o.grand_total),0) as revenue, COUNT(o.id) as orders FROM customers c LEFT JOIN orders o ON o.customer_id=c.id GROUP BY c.id ORDER BY revenue DESC LIMIT 20");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Reports</h1>
        <p class="page-sub">Sales, customer purchases and export-ready analysis</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="reports.php?export=orders&format=csv" class="btn btn-outline-primary btn-sm">Orders CSV</a>
        <a href="reports.php?export=orders&format=xls" class="btn btn-outline-secondary btn-sm">Orders XLS</a>
        <a href="reports.php?export=prescriptions&format=csv" class="btn btn-outline-primary btn-sm">Prescriptions CSV</a>
        <a href="reports.php?export=prescriptions&format=xls" class="btn btn-outline-secondary btn-sm">Prescriptions XLS</a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Yearly Comparison</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Year</th><th>Orders</th><th>Revenue</th></tr></thead>
                    <tbody>
                    <?php if ($yearly->num_rows === 0): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No sales data available.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $yearly->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['year'] ?></td>
                            <td><?= $row['order_count'] ?></td>
                            <td>₹<?= number_format($row['revenue'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Monthly Revenue Summary</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Month</th><th>Orders</th><th>Revenue</th></tr></thead>
                    <tbody>
                    <?php if ($monthly->num_rows === 0): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No monthly revenue found.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $monthly->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('M Y', strtotime($row['period'] . '-01')) ?></td>
                            <td><?= $row['order_count'] ?></td>
                            <td>₹<?= number_format($row['revenue'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Daily Sales Summary</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
                    <tbody>
                    <?php if ($daily->num_rows === 0): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No daily sales available.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $daily->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($row['day'])) ?></td>
                            <td><?= $row['order_count'] ?></td>
                            <td>₹<?= number_format($row['revenue'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Customer-wise Purchase History</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Customer</th><th>Orders</th><th>Revenue</th><th>Contact</th></tr></thead>
                    <tbody>
                    <?php if ($customer_summary->num_rows === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No customer purchase history found.</td></tr>
                    <?php else: ?>
                        <?php while ($row = $customer_summary->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= $row['orders'] ?></td>
                            <td>₹<?= number_format($row['revenue'],2) ?></td>
                            <td class="text-muted small"><?= htmlspecialchars($row['phone'] ?: '-') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php';
