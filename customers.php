<?php
require_once 'includes/db.php';

$msg = ''; $err = '';

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name    = sanitize($conn, $_POST['name']);
    $email   = sanitize($conn, $_POST['email']);
    $phone   = sanitize($conn, $_POST['phone']);
    $dob     = sanitize($conn, $_POST['dob']);
    $gender  = sanitize($conn, $_POST['gender']);
    $address = sanitize($conn, $_POST['address']);

    if ($_POST['action'] === 'add') {
        $sql = "INSERT INTO customers (name,email,phone,dob,gender,address) VALUES ('$name','$email','$phone','$dob','$gender','$address')";
        if ($conn->query($sql)) $msg = 'Customer added successfully!';
        else $err = 'Error: ' . $conn->error;
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $sql = "UPDATE customers SET name='$name',email='$email',phone='$phone',dob='$dob',gender='$gender',address='$address' WHERE id=$id";
        if ($conn->query($sql)) $msg = 'Customer updated!';
        else $err = 'Error: ' . $conn->error;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM customers WHERE id=$id");
    header('Location: customers.php?msg=Customer+deleted');
    exit;
}

// Fetch edit data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM customers WHERE id=$id")->fetch_assoc();
}

// Fetch all customers with purchase and prescription counts
$customers = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id=c.id) as order_count, (SELECT COUNT(*) FROM prescriptions p WHERE p.customer_id=c.id) as rx_count FROM customers c ORDER BY created_at DESC");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-sub">Manage your customer database</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="setAddMode()">
        <i class="bi bi-person-plus-fill me-1"></i> Add Customer
    </button>
</div>

<?php if ($msg): ?><div class="alert alert-success alert-auto"><i class="bi bi-check-circle me-2"></i><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i><?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-auto"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-3">
        <span><i class="bi bi-people-fill me-2"></i>All Customers</span>
        <div class="search-bar" style="min-width:240px">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Search customers..." data-table-search="customersTable">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="customersTable">
            <thead>
                <tr><th>#</th><th>Name</th><th>Phone</th><th>Email</th><th>Orders</th><th>Rx</th><th>Gender</th><th>DOB</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($customers->num_rows === 0): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No customers found. Add your first customer!</td></tr>
            <?php else: ?>
            <?php $colors=['blue','amber','green','red']; $i=0; while($c = $customers->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $c['id'] ?></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar <?= $colors[$i%4] ?>"><?= strtoupper(substr($c['name'],0,1)) ?></div>
                        <div>
                            <div class="fw-100"><?= htmlspecialchars($c['name']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($c['address'] ?? '') ?></div>
                        </div>
                    </div>
                </td>
                <td><?= htmlspecialchars($c['phone']) ?></td>
                <td><?= htmlspecialchars($c['email'] ?? '-') ?></td>
                <td><span class="badge bg-light text-dark border"><?= $c['order_count'] ?> orders</span></td>
                <td><span class="badge bg-light text-dark border"><?= $c['rx_count'] ?> Rx</span></td>
                <td><span class="badge bg-<?= $c['gender']==='Female'?'danger':($c['gender']==='Male'?'primary':'secondary') ?>"><?= $c['gender'] ?></span></td>
                <td class="text-muted small"><?= $c['dob'] ? date('d M Y', strtotime($c['dob'])) : '-' ?></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="customer_profile.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Profile">
                            <i class="bi bi-person-lines-fill"></i>
                        </a>
                        <button class="btn btn-sm btn-outline-primary" onclick="editCustomer(<?= htmlspecialchars(json_encode($c)) ?>)" title="Edit">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <a href="prescriptions.php?customer_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-success" title="Prescriptions">
                            <i class="bi bi-file-medical"></i>
                        </a>
                        <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('customers.php?delete=<?= $c['id'] ?>','<?= addslashes($c['name']) ?>')" title="Delete">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php $i++; endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="customerId">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle"><i class="bi bi-person-plus-fill me-2"></i>Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" id="fName" class="form-control" required placeholder="e.g. Arjun Sharma">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" maxlength="10"  name="phone" id="fPhone" class="form-control" required placeholder="10-digit mobile">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="fEmail" class="form-control" placeholder="email@example.com">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" id="fDob" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" id="fGender" class="form-select">
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="fAddress" class="form-control" rows="2" placeholder="Full address"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setAddMode() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-person-plus-fill me-2"></i>Add Customer';
    ['fName','fPhone','fEmail','fDob','fAddress'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('fGender').value = '';
    document.getElementById('customerId').value = '';
}
function editCustomer(data) {
    document.getElementById('formAction').value = 'edit';
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil-fill me-2"></i>Edit Customer';
    document.getElementById('customerId').value = data.id;
    document.getElementById('fName').value = data.name || '';
    document.getElementById('fPhone').value = data.phone || '';
    document.getElementById('fEmail').value = data.email || '';
    document.getElementById('fDob').value = data.dob || '';
    document.getElementById('fGender').value = data.gender || '';
    document.getElementById('fAddress').value = data.address || '';
    new bootstrap.Modal(document.getElementById('customerModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
