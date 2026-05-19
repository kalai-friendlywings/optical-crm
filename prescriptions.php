<?php
require_once 'includes/db.php';

$msg = ''; $err = '';

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $cid    = (int)$_POST['customer_id'];
    $doc    = sanitize($conn, $_POST['doctor_name']);
    $date   = sanitize($conn, $_POST['prescription_date']);
    $notes  = sanitize($conn, $_POST['notes']);
    $r_sph  = (float)$_POST['r_sph']; $r_cyl  = (float)$_POST['r_cyl']; $r_axis = (int)$_POST['r_axis'];
    $r_add  = (float)$_POST['r_add']; $r_va   = sanitize($conn, $_POST['r_va']);
    $l_sph  = (float)$_POST['l_sph']; $l_cyl  = (float)$_POST['l_cyl']; $l_axis = (int)$_POST['l_axis'];
    $l_add  = (float)$_POST['l_add']; $l_va   = sanitize($conn, $_POST['l_va']);
    $pd_r   = (float)$_POST['pd_right']; $pd_l = (float)$_POST['pd_left'];

    if ($_POST['action'] === 'add') {
        $sql = "INSERT INTO prescriptions 
            (customer_id,doctor_name,prescription_date,right_sph,right_cyl,right_axis,right_add,right_va,left_sph,left_cyl,left_axis,left_add,left_va,pd_right,pd_left,notes) 
            VALUES ($cid,'$doc','$date',$r_sph,$r_cyl,$r_axis,$r_add,'$r_va',$l_sph,$l_cyl,$l_axis,$l_add,'$l_va',$pd_r,$pd_l,'$notes')";
        if ($conn->query($sql)) $msg = 'Prescription saved!';
        else $err = $conn->error;
    }
}

// Delete
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM prescriptions WHERE id=".(int)$_GET['delete']);
    header('Location: prescriptions.php?msg=Deleted');
    exit;
}

// Filter by customer
$filter_cid = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$where = $filter_cid ? "WHERE p.customer_id=$filter_cid" : '';

$prescriptions = $conn->query("
    SELECT p.*, c.name as customer_name 
    FROM prescriptions p 
    LEFT JOIN customers c ON p.customer_id=c.id 
    $where
    ORDER BY p.created_at DESC
");
$customers = $conn->query("SELECT id,name FROM customers ORDER BY name");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Prescriptions</h1>
        <p class="page-sub">Eye prescriptions & refraction records</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rxModal">
        <i class="bi bi-file-medical-fill me-1"></i> Add Prescription
    </button>
</div>

<?php if ($msg): ?><div class="alert alert-success alert-auto"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-auto"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<?php if ($filter_cid): 
    $cn = $conn->query("SELECT name FROM customers WHERE id=$filter_cid")->fetch_assoc();
?>
<div class="alert alert-info d-flex justify-content-between align-items-center">
    <span><i class="bi bi-person-fill me-2"></i>Showing prescriptions for: <strong><?= htmlspecialchars($cn['name']) ?></strong></span>
    <a href="prescriptions.php" class="btn btn-sm btn-light">Show All</a>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-3">
        <span><i class="bi bi-file-medical-fill me-2"></i>Prescription Records</span>
        <div class="search-bar" style="min-width:240px">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Search..." data-table-search="rxTable">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="rxTable">
            <thead>
                <tr><th>#</th><th>Patient</th><th>Date</th><th>Doctor</th><th>Right Eye</th><th>Left Eye</th><th>PD</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($prescriptions->num_rows === 0): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No prescriptions found.</td></tr>
            <?php else: ?>
            <?php while($r = $prescriptions->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $r['id'] ?></td>
                <td><span class="fw-100"><?= htmlspecialchars($r['customer_name'] ?? '-') ?></span></td>
                <td class="small"><?= $r['prescription_date'] ? date('d M Y', strtotime($r['prescription_date'])) : '-' ?></td>
                <td class="small"><?= htmlspecialchars($r['doctor_name'] ?? '-') ?></td>
                <td class="small">
                    <span class="badge bg-light text-dark border">
                        SPH: <?= sprintf('%+.2f', $r['right_sph']) ?>  
                        CYL: <?= sprintf('%+.2f', $r['right_cyl']) ?>  
                        Ax: <?= $r['right_axis'] ?>°
                    </span>
                </td>
                <td class="small">
                    <span class="badge bg-light text-dark border">
                        SPH: <?= sprintf('%+.2f', $r['left_sph']) ?>  
                        CYL: <?= sprintf('%+.2f', $r['left_cyl']) ?>  
                        Ax: <?= $r['left_axis'] ?>°
                    </span>
                </td>
                <td class="small">
                    <div><strong>PD:</strong> <?= $r['pd_right'] ?>/<?= $r['pd_left'] ?> mm</div>
                    <?php if ($r['notes']): ?><div class="text-muted small mt-1"><strong>Notes:</strong> <?= htmlspecialchars($r['notes']) ?></div><?php endif; ?>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('prescriptions.php?delete=<?= $r['id'] ?>','Rx #<?= $r['id'] ?>')">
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

<!-- Rx Modal -->
<div class="modal fade" id="rxModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-file-medical-fill me-2"></i>New Prescription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Patient *</label>
                            <select name="customer_id" class="form-select" required <?= $filter_cid ? 'disabled' : '' ?>>
                                <option value="">Select Patient</option>
                                <?php $customers->data_seek(0); while($c = $customers->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>" <?= $filter_cid==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <?php if ($filter_cid): ?><input type="hidden" name="customer_id" value="<?= $filter_cid ?>"><?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Doctor Name</label>
                            <input type="text" name="doctor_name" class="form-control" placeholder="Dr. Name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Prescription Date</label>
                            <input type="date" name="prescription_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>

                        <!-- Right Eye -->
                        <div class="col-12"><div class="form-section-title">Right Eye (OD)</div></div>
                        <div class="col-md-2"><label class="form-label">SPH</label><input type="number" name="r_sph" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">CYL</label><input type="number" name="r_cyl" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">AXIS</label><input type="number" name="r_axis" min="0" max="180" class="form-control" placeholder="0"></div>
                        <div class="col-md-2"><label class="form-label">ADD</label><input type="number" name="r_add" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">VA</label><input type="text" name="r_va" class="form-control" placeholder="6/6"></div>

                        <!-- Left Eye -->
                        <div class="col-12"><div class="form-section-title">Left Eye (OS)</div></div>
                        <div class="col-md-2"><label class="form-label">SPH</label><input type="number" name="l_sph" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">CYL</label><input type="number" name="l_cyl" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">AXIS</label><input type="number" name="l_axis" min="0" max="180" class="form-control" placeholder="0"></div>
                        <div class="col-md-2"><label class="form-label">ADD</label><input type="number" name="l_add" step="0.25" class="form-control" placeholder="0.00"></div>
                        <div class="col-md-2"><label class="form-label">VA</label><input type="text" name="l_va" class="form-control" placeholder="6/6"></div>

                        <!-- PD & Notes -->
                        <div class="col-12"><div class="form-section-title">PD & Notes</div></div>
                        <div class="col-md-2"><label class="form-label">PD Right (mm)</label><input type="number" name="pd_right" step="0.5" class="form-control" placeholder="32.0"></div>
                        <div class="col-md-2"><label class="form-label">PD Left (mm)</label><input type="number" name="pd_left" step="0.5" class="form-control" placeholder="32.0"></div>
                        <div class="col-md-8"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
