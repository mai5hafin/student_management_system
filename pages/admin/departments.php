<?php
// ============================================================
//  pages/admin/departments.php — Department CRUD
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Department Management';
$activeMenu = 'departments';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Department WHERE dept_id=$id");
    setFlash('success','Department deleted.');
    redirect(BASE_URL.'pages/admin/departments.php');
}

// ── SAVE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $did   = (int)($_POST['dept_id'] ?? 0);
    $name  = clean($_POST['dept_name'] ?? '');
    $hod   = clean($_POST['hod_name']  ?? '');
    if (!$name) $errors[] = 'Department name required.';
    if (empty($errors)) {
        if ($did) {
            $s = $conn->prepare("UPDATE Department SET dept_name=?,hod_name=? WHERE dept_id=?");
            $s->bind_param('ssi',$name,$hod,$did); $s->execute(); $s->close();
            setFlash('success','Department updated.');
        } else {
            $s = $conn->prepare("INSERT INTO Department (dept_name,hod_name) VALUES (?,?)");
            $s->bind_param('ss',$name,$hod); $s->execute(); $s->close();
            setFlash('success','Department added.');
        }
        redirect(BASE_URL.'pages/admin/departments.php');
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Department WHERE dept_id=?");
    $r->bind_param('i',$id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

$departments = $conn->query(
    "SELECT d.*, COUNT(s.student_id) AS student_count
     FROM Department d
     LEFT JOIN Student s ON d.dept_id=s.dept_id
     GROUP BY d.dept_id ORDER BY d.dept_name"
);

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h4><i class="bi bi-building me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Department</h4>
  <a href="<?= BASE_URL ?>pages/admin/departments.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>
<div class="card"><div class="card-body p-4">
<form method="POST">
  <input type="hidden" name="dept_id" value="<?= $editData['dept_id'] ?? '' ?>">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Department Name *</label>
      <input type="text" name="dept_name" class="form-control" required
             value="<?= htmlspecialchars($editData['dept_name'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">HOD Name</label>
      <input type="text" name="hod_name" class="form-control"
             value="<?= htmlspecialchars($editData['hod_name'] ?? '') ?>">
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?>
    </button>
    <a href="<?= BASE_URL ?>pages/admin/departments.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<div class="page-header">
  <h4><i class="bi bi-building me-2"></i>Departments</h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Add Department</a>
</div>
<div class="card"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Department</th><th>HOD</th><th>Students</th><th>Actions</th></tr></thead>
  <tbody>
    <?php $i=1; while($d=$departments->fetch_assoc()): ?>
    <tr>
      <td><?= $i++ ?></td>
      <td class="fw-semibold"><?= htmlspecialchars($d['dept_name']) ?></td>
      <td><?= htmlspecialchars($d['hod_name'] ?? '—') ?></td>
      <td><span class="badge bg-primary"><?= $d['student_count'] ?></span></td>
      <td>
        <a href="?action=edit&id=<?= $d['dept_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
          <i class="bi bi-pencil"></i></a>
        <a href="?action=delete&id=<?= $d['dept_id'] ?>" class="btn btn-sm btn-outline-danger"
           data-confirm="Delete this department?">
          <i class="bi bi-trash"></i></a>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
</div></div>
<?php endif; ?>

<?php layoutClose(); ?>
<script src="<?= BASE_URL ?>js/main.js"></script>
</body></html>
