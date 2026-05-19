<?php
require_once 'includes/db.php';

$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$customer = $conn->query("SELECT * FROM customers WHERE id=$customer_id")->fetch_assoc();
if (!$customer) {
    header('Location: customers.php');
    exit;
}

$orders = $conn->query("SELECT * FROM orders WHERE customer_id=$customer_id ORDER BY created_at DESC");
$prescriptions = $conn->query("SELECT * FROM prescriptions WHERE customer_id=$customer_id ORDER BY prescription_date DESC");

$totals = $conn->query("SELECT COUNT(*) as total_orders, COALESCE(SUM(grand_total),0) as total_spend FROM orders WHERE customer_id=$customer_id")->fetch_assoc();
$rx_count = $conn->query("SELECT COUNT(*) as total_rx FROM prescriptions WHERE customer_id=$customer_id")->fetch_assoc()['total_rx'];

$timeline = [];
while ($order = $orders->fetch_assoc()) {
    $timeline[] = [
        'type' => 'order',
        'date' => $order['created_at'],
        'label' => 'Order #' . str_pad($order['id'],4,'0',STR_PAD_LEFT),
        'detail' => '₹' . number_format($order['grand_total'],2) . ' – ' . $order['order_status'],
        'link' => 'orders.php?order=' . $order['id']
    ];
}
while ($rx = $prescriptions->fetch_assoc()) {
    $timeline[] = [
        'type' => 'rx',
        'date' => $rx['prescription_date'] ? $rx['prescription_date'] . ' 00:00:00' : $rx['created_at'],
        'label' => 'Prescription #' . str_pad($rx['id'],4,'0',STR_PAD_LEFT),
        'detail' => 'Doctor: ' . ($rx['doctor_name'] ?: 'Unknown'),
        'link' => 'prescriptions.php?customer_id=' . $customer_id
    ];
}

usort($timeline, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Customer Profile</h1>
        <p class="page-sub">Detailed purchase and prescription history for <?= htmlspecialchars($customer['name']) ?></p>
    </div>
    <a href="customers.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Customers</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card p-4">
            <h5 class="fw-700 mb-3">Profile Summary</h5>
            <p class="mb-2"><strong>Name:</strong> <?= htmlspecialchars($customer['name']) ?></p>
            <p class="mb-2"><strong>Phone:</strong> <?= htmlspecialchars($customer['phone']) ?></p>
            <p class="mb-2"><strong>Email:</strong> <?= htmlspecialchars($customer['email'] ?: '-') ?></p>
            <p class="mb-2"><strong>DOB:</strong> <?= $customer['dob'] ? date('d M Y', strtotime($customer['dob'])) : '-' ?></p>
            <p class="mb-2"><strong>Gender:</strong> <?= htmlspecialchars($customer['gender'] ?: '-') ?></p>
            <p class="mb-2"><strong>Address:</strong> <?= nl2br(htmlspecialchars($customer['address'] ?: '-')) ?></p>
            <hr>
            <p class="mb-2"><strong>Total Orders:</strong> <?= $totals['total_orders'] ?></p>
            <p class="mb-2"><strong>Total Spend:</strong> ₹<?= number_format($totals['total_spend'],2) ?></p>
            <p class="mb-2"><strong>Prescriptions:</strong> <?= $rx_count ?></p>
            <?php if ($customer['phone']):
                $phone = preg_replace('/\D+/', '', $customer['phone']);
                if (strlen($phone) === 10) $phone = '91' . $phone;
                $message = rawurlencode("Hi {$customer['name']}, this is a reminder from OptiCRM. Please confirm your next appointment.");
            ?>
            <div class="d-flex gap-2 mt-3">
                <a href="https://wa.me/<?= $phone ?>?text=<?= $message ?>" target="_blank" class="btn btn-success btn-sm"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
                <a href="sms:<?= $phone ?>?body=<?= $message ?>" class="btn btn-info btn-sm text-white"><i class="bi bi-chat-dots me-1"></i>SMS</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card p-4">
            <h5 class="fw-700 mb-3">History Timeline</h5>
            <?php if (empty($timeline)): ?>
                <div class="text-center text-muted py-4">No history available.</div>
            <?php else: ?>
                <div class="timeline-list">
                    <?php foreach ($timeline as $event): ?>
                    <div class="d-flex align-items-start gap-3 mb-3 p-3 rounded" style="background:#f8f9ff;">
                        <div class="avatar <?= $event['type'] === 'order' ? 'blue' : 'green' ?>"><?= $event['type'] === 'order' ? 'O' : 'Rx' ?></div>
                        <div>
                            <div class="fw-600 mb-1"><?= htmlspecialchars($event['label']) ?></div>
                            <div class="text-muted small mb-1"><?= date('d M Y, h:i A', strtotime($event['date'])) ?></div>
                            <div class="small"><?= htmlspecialchars($event['detail']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Purchase History</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php $orders = $conn->query("SELECT * FROM orders WHERE customer_id=$customer_id ORDER BY created_at DESC"); ?>
                    <?php if ($orders->num_rows === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No purchases yet.</td></tr>
                    <?php else: ?>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= str_pad($order['id'],4,'0',STR_PAD_LEFT) ?></td>
                            <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                            <td>₹<?= number_format($order['grand_total'],2) ?></td>
                            <td><span class="pill pill-<?= strtolower($order['order_status']) ?>"><?= $order['order_status'] ?></span></td>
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
            <div class="card-header">Prescriptions</div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Rx #</th><th>Date</th><th>Doctor</th><th>Right</th><th>Left</th></tr></thead>
                    <tbody>
                    <?php $prescriptions = $conn->query("SELECT * FROM prescriptions WHERE customer_id=$customer_id ORDER BY prescription_date DESC"); ?>
                    <?php if ($prescriptions->num_rows === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No prescriptions recorded.</td></tr>
                    <?php else: ?>
                        <?php while ($rx = $prescriptions->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= str_pad($rx['id'],4,'0',STR_PAD_LEFT) ?></td>
                            <td><?= $rx['prescription_date'] ? date('d M Y', strtotime($rx['prescription_date'])) : '-' ?></td>
                            <td><?= htmlspecialchars($rx['doctor_name'] ?: '-') ?></td>
                            <td><?= sprintf('%+.2f / %+.2f', $rx['right_sph'] ?: 0, $rx['right_cyl'] ?: 0) ?></td>
                            <td><?= sprintf('%+.2f / %+.2f', $rx['left_sph'] ?: 0, $rx['left_cyl'] ?: 0) ?></td>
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
