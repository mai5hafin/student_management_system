<?php
// ============================================================
//  pages/admin/fees.php — Fee Management
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Fee Management';
$activeMenu = 'fees';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

$students = $conn->query("SELECT student_id, name FROM Student ORDER BY name");

// ── QUICK STATUS TOGGLE ────────────────────────────────────
if ($action === 'markpaid' && $id) {
    $conn->query(
        "UPDATE Fee SET status='Paid', payment_date=CURDATE() WHERE fee_id=$id"
    );
    setFlash('success', 'Fee marked as Paid.');
    redirect(BASE_URL . 'pages/admin/fees.php');
}
if ($action === 'markpending' && $id) {
    $conn->query(
        "UPDATE Fee SET status='Pending', payment_date=NULL WHERE fee_id=$id"
    );
    setFlash('success', 'Fee marked as Pending.');
    redirect(BASE_URL . 'pages/admin/fees.php');
}

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Fee WHERE fee_id=$id");
    setFlash('success', 'Fee record deleted.');
    redirect(BASE_URL . 'pages/admin/fees.php');
}

// ── SAVE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid      = (int)($_POST['fee_id']     ?? 0);
    $stu_id   = (int)($_POST['student_id'] ?? 0);
    $amount   = (float)($_POST['amount']   ?? 0);
    $pay_date = clean($_POST['payment_date'] ?? '');
    $status   = in_array($_POST['status'] ?? '', ['Paid','Pending'])
                ? $_POST['status'] : 'Pending';

    if (!$stu_id)   $errors[] = 'Please select a student.';
    if ($amount <= 0) $errors[] = 'Amount must be greater than 0.';
    if ($status === 'Paid' && !$pay_date) $pay_date = date('Y-m-d');
    if ($status === 'Pending') $pay_date = null;

    if (empty($errors)) {
        if ($fid) {
            $s = $conn->prepare(
                "UPDATE Fee SET student_id=?,amount=?,payment_date=?,status=?
                 WHERE fee_id=?"
            );
            $s->bind_param('idssi', $stu_id, $amount, $pay_date, $status, $fid);
        } else {
            $s = $conn->prepare(
                "INSERT INTO Fee (student_id,amount,payment_date,status) VALUES (?,?,?,?)"
            );
            $s->bind_param('idss', $stu_id, $amount, $pay_date, $status);
        }
        $s->execute(); $s->close();
        setFlash('success', 'Fee record saved.');
        redirect(BASE_URL . 'pages/admin/fees.php');
    }
}

// ── EDIT LOAD ──────────────────────────────────────────────
$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Fee WHERE fee_id=?");
    $r->bind_param('i', $id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

// ── SUMMARY STATS ──────────────────────────────────────────
$totalPaid    = (float)$conn->query(
    "SELECT COALESCE(SUM(amount),0) FROM Fee WHERE status='Paid'")->fetch_row()[0];
$totalPending = (float)$conn->query(
    "SELECT COALESCE(SUM(amount),0) FROM Fee WHERE status='Pending'")->fetch_row()[0];
$countPaid    = (int)$conn->query(
    "SELECT COUNT(*) FROM Fee WHERE status='Paid'")->fetch_row()[0];
$countPending = (int)$conn->query(
    "SELECT COUNT(*) FROM Fee WHERE status='Pending'")->fetch_row()[0];

// ── LIST ───────────────────────────────────────────────────
$filter_status = clean($_GET['filter_status'] ?? '');
$search        = clean($_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($filter_status) $where .= " AND f.status='$filter_status'";
if ($search)        $where .= " AND s.name LIKE '%$search%'";

$baseSql = "SELECT f.*, s.name AS student_name
            FROM Fee f
            JOIN Student s ON f.student_id=s.student_id
            $where ORDER BY f.fee_id DESC";
[$fees, $totalPages, $curPage] = paginate($conn, $baseSql, 15);

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ── FORM ─────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-cash-coin me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Fee Record</h4>
  <a href="<?= BASE_URL ?>pages/admin/fees.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>
<div class="card"><div class="card-body p-4" style="max-width:600px">
<form method="POST">
  <input type="hidden" name="fee_id" value="<?= $editData['fee_id'] ?? '' ?>">
  <div class="row g-3">
    <div class="col-12">
      <label class="form-label">Student *</label>
      <select name="student_id" class="form-select" required>
        <option value="">-- Select Student --</option>
        <?php if ($students) { $students->data_seek(0); while($s=$students->fetch_assoc()): ?>
          <option value="<?= $s['student_id'] ?>"
            <?= (($editData['student_id']??'')==$s['student_id']?'selected':'') ?>>
            <?= htmlspecialchars($s['name']) ?></option>
        <?php endwhile; } ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Amount (৳) *</label>
      <input type="number" name="amount" class="form-control"
             min="1" step="0.01"
             value="<?= $editData['amount'] ?? '' ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Status *</label>
      <select name="status" class="form-select" id="statusSelect" required>
        <option value="Pending" <?= (($editData['status']??'Pending')==='Pending'?'selected':'') ?>>Pending</option>
        <option value="Paid"    <?= (($editData['status']??'')==='Paid'?'selected':'') ?>>Paid</option>
      </select>
    </div>
    <div class="col-md-6" id="payDateWrap"
         style="display:<?= (($editData['status']??'Pending')==='Paid'?'block':'none') ?>">
      <label class="form-label">Payment Date</label>
      <input type="date" name="payment_date" class="form-control"
             value="<?= $editData['payment_date'] ?? date('Y-m-d') ?>">
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?> Fee
    </button>
    <a href="<?= BASE_URL ?>pages/admin/fees.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<!-- ── LIST ─────────────────────────────────────────────── -->
<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="stat-card" style="background:#e6f4ea">
      <div class="stat-icon" style="background:#0f9d58"><i class="bi bi-check-circle-fill"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#0f9d58"><?= $countPaid ?></div>
        <div class="label">Paid Records</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card" style="background:#fce8e6">
      <div class="stat-icon" style="background:#e53935"><i class="bi bi-clock-fill"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#e53935"><?= $countPending ?></div>
        <div class="label">Pending Records</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card" style="background:#e0f2f1">
      <div class="stat-icon" style="background:#00897b"><i class="bi bi-cash-stack"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#00897b;font-size:1.3rem">
          ৳<?= number_format($totalPaid, 2) ?></div>
        <div class="label">Total Collected</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card" style="background:#fff3e0">
      <div class="stat-icon" style="background:#f57c00"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#f57c00;font-size:1.3rem">
          ৳<?= number_format($totalPending, 2) ?></div>
        <div class="label">Total Pending</div>
      </div>
    </div>
  </div>
</div>

<div class="page-header">
  <h4><i class="bi bi-cash-coin me-2"></i>Fee Records</h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Add Fee Record</a>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-2 flex-wrap">
      <input type="text" name="search" class="form-control form-control-sm"
             placeholder="Search student name…"
             value="<?= htmlspecialchars($search) ?>" style="max-width:220px">
      <select name="filter_status" class="form-select form-select-sm" style="max-width:150px">
        <option value="">All Status</option>
        <option value="Paid"    <?= ($filter_status==='Paid'   ?'selected':'') ?>>Paid</option>
        <option value="Pending" <?= ($filter_status==='Pending'?'selected':'') ?>>Pending</option>
      </select>
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
      <a href="?" class="btn btn-sm btn-outline-secondary">Clear</a>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th><th>Student</th><th>Amount</th>
            <th>Payment Date</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; while($f=$fees->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($f['student_name']) ?></td>
            <td>৳<?= number_format($f['amount'], 2) ?></td>
            <td>
              <?= $f['payment_date']
                  ? date('d M Y', strtotime($f['payment_date']))
                  : '<span class="text-muted">—</span>' ?>
            </td>
            <td>
              <?php if ($f['status'] === 'Paid'): ?>
                <span class="badge bg-success"><i class="bi bi-check me-1"></i>Paid</span>
              <?php else: ?>
                <span class="badge bg-danger"><i class="bi bi-clock me-1"></i>Pending</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($f['status'] === 'Pending'): ?>
                <a href="?action=markpaid&id=<?= $f['fee_id'] ?>"
                   class="btn btn-sm btn-success me-1"
                   data-confirm="Mark this fee as Paid?">
                  <i class="bi bi-check-circle"></i></a>
              <?php else: ?>
                <a href="?action=markpending&id=<?= $f['fee_id'] ?>"
                   class="btn btn-sm btn-warning me-1"
                   data-confirm="Mark this fee as Pending?">
                  <i class="bi bi-arrow-counterclockwise"></i></a>
              <?php endif; ?>
              <a href="?action=edit&id=<?= $f['fee_id'] ?>"
                 class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-pencil"></i></a>
              <a href="?action=delete&id=<?= $f['fee_id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 data-confirm="Delete this fee record?">
                <i class="bi bi-trash"></i></a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-center py-3">
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for ($p=1; $p<=$totalPages; $p++): ?>
        <li class="page-item <?= $p==$curPage?'active':'' ?>">
          <a class="page-link"
             href="?search=<?= urlencode($search) ?>&filter_status=<?= urlencode($filter_status) ?>&page=<?= $p ?>">
            <?= $p ?></a>
        </li>
        <?php endfor; ?>
      </ul></nav>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php layoutClose(); ?>
<script src="<?= BASE_URL ?>js/main.js"></script>
<script>
// Show/hide payment date based on status
const ss = document.getElementById('statusSelect');
const dw = document.getElementById('payDateWrap');
if (ss && dw) {
  ss.addEventListener('change', function() {
    dw.style.display = this.value === 'Paid' ? 'block' : 'none';
  });
}
</script>
</body></html>
