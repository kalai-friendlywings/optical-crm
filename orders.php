<?php
require_once 'includes/db.php';

$msg = ''; $err = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $cid      = (int)$_POST['customer_id'];
        $pay_met  = sanitize($conn, $_POST['payment_method']);
        $pay_stat = sanitize($conn, $_POST['payment_status']);
        $o_stat   = sanitize($conn, $_POST['order_status']);
        $notes    = sanitize($conn, $_POST['notes']);
        $discount = (float)$_POST['discount'];

        $product_ids  = $_POST['product_id'];
        $quantities   = $_POST['quantity'];
        $unit_prices  = $_POST['unit_price'];

        // Calculate totals
        $total = 0;
        foreach ($product_ids as $k => $pid) {
            if (empty($pid)) continue;
            $total += (float)$unit_prices[$k] * (int)$quantities[$k];
        }
        $grand_total = $total - $discount;

        $conn->begin_transaction();
        try {
            $sql = "INSERT INTO orders (customer_id,total,discount,grand_total,payment_method,payment_status,order_status,notes) VALUES ($cid,$total,$discount,$grand_total,'$pay_met','$pay_stat','$o_stat','$notes')";
            $conn->query($sql);
            $order_id = $conn->insert_id;

            foreach ($product_ids as $k => $pid) {
                if (empty($pid)) continue;
                $qty = (int)$quantities[$k];
                $up  = (float)$unit_prices[$k];
                $sub = $qty * $up;
                $conn->query("INSERT INTO order_items (order_id,product_id,quantity,unit_price,subtotal) VALUES ($order_id,$pid,$qty,$up,$sub)");
                $conn->query("UPDATE products SET stock=stock-$qty WHERE id=$pid AND stock>=$qty");
            }
            $conn->commit();
            $msg = 'Order #' . str_pad($order_id, 4, '0', STR_PAD_LEFT) . ' created!';
        } catch (Exception $e) {
            $conn->rollback();
            $err = 'Order failed: ' . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'status') {
        $id  = (int)$_POST['order_id'];
        $st  = sanitize($conn, $_POST['order_status']);
        $conn->query("UPDATE orders SET order_status='$st' WHERE id=$id");
        $msg = 'Status updated!';
    }
}

// Delete
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM orders WHERE id=".(int)$_GET['delete']);
    header('Location: orders.php?msg=Order+deleted'); exit;
}

$orders = $conn->query("
    SELECT o.*, c.name as customer_name, 
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id=o.id) as item_count
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id=c.id 
    ORDER BY o.created_at DESC
");

$customers = $conn->query("SELECT id,name FROM customers ORDER BY name");
$products  = $conn->query("SELECT id,name,price,stock FROM products WHERE stock>0 ORDER BY name");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-sub">Sales orders and billing management</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal">
        <i class="bi bi-cart-plus-fill me-1"></i> New Order
    </button>
</div>

<?php if ($msg): ?><div class="alert alert-success alert-auto"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-auto"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-3">
        <span><i class="bi bi-cart-fill me-2"></i>All Orders</span>
        <div class="search-bar" style="min-width:240px">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Search orders..." data-table-search="ordersTable">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="ordersTable">
            <thead>
                <tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($orders->num_rows === 0): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No orders yet.</td></tr>
            <?php else: ?>
            <?php while($o = $orders->fetch_assoc()): ?>
            <tr>
                <td><span class="fw-100 text-primary-dark">#<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?></span></td>
                <td><span class="fw-100"><?= htmlspecialchars($o['customer_name'] ?? 'Walk-in') ?></span></td>
                <td><span class="badge bg-light text-dark border"><?= $o['item_count'] ?> items</span></td>
                <td>
                    <div class="fw-100">₹<?= number_format($o['grand_total'],2) ?></div>
                    <?php if ($o['discount'] > 0): ?><div class="text-muted small">Disc: ₹<?= number_format($o['discount'],2) ?></div><?php endif; ?>
                </td>
                <td>
                    <?php $pc=['Paid'=>'success','Pending'=>'warning','Partial'=>'info']; ?>
                    <div><span class="badge bg-<?= $pc[$o['payment_status']] ?? 'secondary' ?>"><?= $o['payment_status'] ?></span></div>
                    <div class="text-muted small"><?= $o['payment_method'] ?></div>
                </td>
                <td>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <select name="order_status" onchange="this.form.submit()" class="form-select form-select-sm" style="min-width:120px">
                            <?php foreach(['Pending','Processing','Ready','Delivered','Cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $o['order_status']==$s?'selected':'' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td class="text-muted small"><?= date('d M y', strtotime($o['created_at'])) ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('orders.php?delete=<?= $o['id'] ?>','Order #<?= str_pad($o['id'],4,'0',STR_PAD_LEFT) ?>')">
                        <i class="bi bi-trash-fill"></i>
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Order Modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-cart-plus-fill me-2"></i>New Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Customer</label>
                            <select name="customer_id" class="form-select">
                                <option value="0">Walk-in Customer</option>
                                <?php $customers->data_seek(0); while($c=$customers->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option>Cash</option><option>Card</option><option>UPI</option><option>Insurance</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Payment Status</label>
                            <select name="payment_status" class="form-select">
                                <option>Paid</option><option>Pending</option><option>Partial</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Order Status</label>
                            <select name="order_status" class="form-select">
                                <option>Pending</option><option>Processing</option><option>Ready</option><option>Delivered</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Discount (₹)</label>
                            <input type="number" name="discount" class="form-control" min="0" step="0.01" value="0" id="discountAmt">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Any special instructions...">
                        </div>
                    </div>

                    <div class="form-section-title">Order Items</div>
                    <div id="itemsContainer">
                        <div class="row g-2 align-items-end mb-2 item-row">
                            <div class="col-md-5">
                                <label class="form-label small">Product</label>
                                <select name="product_id[]" class="form-select product-select">
                                    <option value="">-- Select Product --</option>
                                    <?php $products->data_seek(0); while($p=$products->fetch_assoc()): ?>
                                    <option class="select-product"value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>"><?= htmlspecialchars($p['name']) ?> (₹<?= number_format($p['price'],2) ?>)</option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Unit Price (₹)</label>
                                <input type="number" name="unit_price[]" class="form-control unit-price" step="0.01" min="0" placeholder="0.00">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Qty</label>
                                <input type="number" name="quantity[]" class="form-control item-qty" min="1" value="1">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Subtotal</label>
                                <input type="text" class="form-control item-subtotal" readonly placeholder="0.00">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="removeRow(this)"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addRow()">
                        <i class="bi bi-plus me-1"></i>Add Item
                    </button>

                    <div class="text-end mt-3 p-3 rounded" style="background:var(--light-bg-border)">
                        <div class="text-muted small">Subtotal: <strong id="subtotalDisplay">₹0.00</strong></div>
                        <div class="text-muted small">Discount: <strong id="discountDisplay">₹0.00</strong></div>
                        <div class="fs-5 fw-700 text-primary-dark">Grand Total: <strong id="grandTotalDisplay">₹0.00</strong></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Create Order</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-fill price when product selected
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('product-select')) {
        const row = e.target.closest('.item-row');
        const opt = e.target.options[e.target.selectedIndex];
        const price = opt.dataset.price || '';
        row.querySelector('.unit-price').value = price;
        updateRow(row);
    }
    if (e.target.classList.contains('unit-price') || e.target.classList.contains('item-qty')) {
        updateRow(e.target.closest('.item-row'));
    }
    if (e.target.id === 'discountAmt') updateTotals();
});

function updateRow(row) {
    const price = parseFloat(row.querySelector('.unit-price').value) || 0;
    const qty   = parseInt(row.querySelector('.item-qty').value) || 0;
    row.querySelector('.item-subtotal').value = '₹' + (price * qty).toFixed(2);
    updateTotals();
}

function updateTotals() {
    let sub = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const price = parseFloat(row.querySelector('.unit-price').value) || 0;
        const qty   = parseInt(row.querySelector('.item-qty').value) || 0;
        sub += price * qty;
    });
    const disc = parseFloat(document.getElementById('discountAmt').value) || 0;
    document.getElementById('subtotalDisplay').textContent = '₹' + sub.toFixed(2);
    document.getElementById('discountDisplay').textContent = '₹' + disc.toFixed(2);
    document.getElementById('grandTotalDisplay').textContent = '₹' + (sub - disc).toFixed(2);
}

function addRow() {
    const container = document.getElementById('itemsContainer');
    const first = container.querySelector('.item-row');
    const clone = first.cloneNode(true);
    clone.querySelectorAll('input').forEach(i => i.value = i.type==='number'&&i.classList.contains('item-qty')?'1':'');
    clone.querySelector('select').value = '';
    container.appendChild(clone);
}

function removeRow(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) { btn.closest('.item-row').remove(); updateTotals(); }
}
</script>

<?php include 'includes/footer.php'; ?>
