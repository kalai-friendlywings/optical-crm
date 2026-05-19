<?php
require_once 'includes/db.php';

$msg = ''; $err = '';

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $cid     = (int)$_POST['customer_id'];
    $date    = sanitize($conn, $_POST['appointment_date']);
    $time    = sanitize($conn, $_POST['appointment_time']);
    $purpose = sanitize($conn, $_POST['purpose']);
    $status  = sanitize($conn, $_POST['status']);
    $notes   = sanitize($conn, $_POST['notes']);

    if ($_POST['action'] === 'add') {
        $sql = "INSERT INTO appointments (customer_id,appointment_date,appointment_time,purpose,status,notes) VALUES ($cid,'$date','$time','$purpose','$status','$notes')";
        if ($conn->query($sql)) $msg = 'Appointment booked!';
        else $err = $conn->error;
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $sql = "UPDATE appointments SET customer_id=$cid,appointment_date='$date',appointment_time='$time',purpose='$purpose',status='$status',notes='$notes' WHERE id=$id";
        if ($conn->query($sql)) $msg = 'Appointment updated!';
        else $err = $conn->error;
    }
}

// Delete
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM appointments WHERE id=".(int)$_GET['delete']);
    header('Location: appointments.php?msg=Appointment+deleted'); exit;
}

$filter = isset($_GET['filter']) ? sanitize($conn, $_GET['filter']) : 'upcoming';
if ($filter === 'today') $where = "WHERE a.appointment_date=CURDATE()";
elseif ($filter === 'upcoming') $where = "WHERE a.appointment_date >= CURDATE()";
elseif ($filter === 'past') $where = "WHERE a.appointment_date < CURDATE()";
else $where = '';

$appointments = $conn->query("
    SELECT a.*, c.name as customer_name, c.phone 
    FROM appointments a 
    LEFT JOIN customers c ON a.customer_id=c.id 
    $where
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
$customers = $conn->query("SELECT id,name FROM customers ORDER BY name");

include 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Appointments</h1>
        <p class="page-sub">Schedule & manage patient appointments</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#apptModal" onclick="setAddMode()">
        <i class="bi bi-calendar-plus-fill me-1"></i> Book Appointment
    </button>
</div>

<?php if ($msg): ?><div class="alert alert-success alert-auto"><?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-auto"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>

<!-- Filter Tabs -->
<div class="d-flex gap-2 mb-3">
    <?php foreach(['upcoming'=>'Upcoming','today'=>'Today','past'=>'Past','all'=>'All'] as $k=>$v): ?>
    <a href="appointments.php?filter=<?= $k ?>" class="btn btn-sm <?= $filter===$k?'btn-primary':'btn-outline-primary' ?>"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between gap-3">
        <span><i class="bi bi-calendar2-check-fill me-2"></i>Appointments</span>
        <div class="search-bar" style="min-width:240px">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Search..." data-table-search="apptTable">
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table" id="apptTable">
            <thead>
                <tr><th>#</th><th>Patient</th><th>Phone</th><th>Date</th><th>Time</th><th>Purpose</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($appointments->num_rows === 0): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No appointments found.</td></tr>
            <?php else: ?>
            <?php $colors=['blue','amber','green','red']; $i=0; while($a = $appointments->fetch_assoc()):
                $phoneRaw = preg_replace('/\D+/', '', $a['phone']);
                if (strlen($phoneRaw) === 10) $phoneRaw = '91' . $phoneRaw;
                $reminderText = rawurlencode('Hi ' . ($a['customer_name'] ?: 'Patient') . ', this is a reminder for your appointment on ' . date('d M Y', strtotime($a['appointment_date'])) . ' at ' . date('h:i A', strtotime($a['appointment_time'])) . '. Please reply to confirm.');
                $waLink = $phoneRaw ? 'https://wa.me/' . $phoneRaw . '?text=' . $reminderText : '';
                $smsLink = $phoneRaw ? 'sms:' . $phoneRaw . '?body=' . $reminderText : '';
            ?>
            <tr>
                <td class="text-muted small"><?= $a['id'] ?></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar <?= $colors[$i%4] ?>"><?= strtoupper(substr($a['customer_name']??'?',0,1)) ?></div>
                        <div class="fw-100"><?= htmlspecialchars($a['customer_name'] ?? 'Unknown') ?></div>
                    </div>
                </td>
                <td class="text-muted small"><?= htmlspecialchars($a['phone'] ?? '-') ?></td>
                <td>
                    <?php $appt_date = strtotime($a['appointment_date']); ?>
                    <div class="fw-100"><?= date('d M Y', $appt_date) ?></div>
                    <?php if ($a['appointment_date'] == date('Y-m-d')): ?>
                    <span class="badge bg-warning text-dark">Today</span>
                    <?php endif; ?>
                </td>
                <td><span class="fw-100 text-primary-dark"><?= date('h:i A', strtotime($a['appointment_time'])) ?></span></td>
                <td><?= htmlspecialchars($a['purpose'] ?? '-') ?></td>
                <td><span class="pill pill-<?= strtolower(str_replace(' ','',$a['status'])) ?>"><?= $a['status'] ?></span></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <button class="btn btn-sm btn-outline-primary" onclick="editAppt(<?= htmlspecialchars(json_encode($a)) ?>)" title="Edit">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <a href="<?= $waLink ?: 'javascript:void(0)' ?>" target="_blank" class="btn btn-sm btn-outline-success<?= $waLink ? '' : ' disabled' ?>" title="WhatsApp Reminder">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                        <a href="<?= $smsLink ?: 'javascript:void(0)' ?>" class="btn btn-sm btn-outline-info<?= $smsLink ? '' : ' disabled' ?>" title="SMS Reminder">
                            <i class="bi bi-chat-dots"></i>
                        </a>
                        <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('appointments.php?delete=<?= $a['id'] ?>','Appointment #<?= $a['id'] ?>')" title="Delete">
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

<!-- Appointment Modal -->
<div class="modal fade" id="apptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="apptAction" value="add">
                <input type="hidden" name="id" id="apptId">
                <div class="modal-header">
                    <h5 class="modal-title" id="apptTitle"><i class="bi bi-calendar-plus-fill me-2"></i>Book Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Patient *</label>
                            <select name="customer_id" id="apptCustomer" class="form-select" required>
                                <option value="">Select Patient</option>
                                <?php $customers->data_seek(0); while($c=$customers->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date *</label>
                            <input type="date" name="appointment_date" id="apptDate" class="form-control" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Time *</label>
                            <input type="time" name="appointment_time" id="apptTime" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Purpose</label>
                            <select name="purpose" id="apptPurpose" class="form-select">
                                <option>Eye Examination</option>
                                <option>Frame Selection</option>
                                <option>Lens Pickup</option>
                                <option>Contact Lens Fitting</option>
                                <option>Follow-up</option>
                                <option>Repair / Adjustment</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <select name="status" id="apptStatus" class="form-select">
                                <option>Scheduled</option>
                                <option>Completed</option>
                                <option>Cancelled</option>
                                <option>No Show</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" id="apptNotes" class="form-control" rows="2" placeholder="Any special notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setAddMode() {
    document.getElementById('apptAction').value = 'add';
    document.getElementById('apptTitle').innerHTML = '<i class="bi bi-calendar-plus-fill me-2"></i>Book Appointment';
    document.getElementById('apptId').value = '';
    document.getElementById('apptCustomer').value = '';
    document.getElementById('apptDate').value = '';
    document.getElementById('apptTime').value = '';
    document.getElementById('apptStatus').value = 'Scheduled';
    document.getElementById('apptNotes').value = '';
}
function editAppt(a) {
    document.getElementById('apptAction').value = 'edit';
    document.getElementById('apptTitle').innerHTML = '<i class="bi bi-pencil-fill me-2"></i>Edit Appointment';
    document.getElementById('apptId').value = a.id;
    document.getElementById('apptCustomer').value = a.customer_id;
    document.getElementById('apptDate').value = a.appointment_date;
    document.getElementById('apptTime').value = a.appointment_time;
    document.getElementById('apptPurpose').value = a.purpose;
    document.getElementById('apptStatus').value = a.status;
    document.getElementById('apptNotes').value = a.notes || '';
    new bootstrap.Modal(document.getElementById('apptModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
