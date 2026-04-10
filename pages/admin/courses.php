<?php
// ============================================================
//  pages/admin/courses.php — Course CRUD
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Course Management';
$activeMenu = 'courses';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

$depts = $conn->query("SELECT dept_id,dept_name FROM Department ORDER BY dept_name");

if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Course WHERE course_id=$id");
    setFlash('success','Course deleted.');
    redirect(BASE_URL.'pages/admin/courses.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid    = (int)($_POST['course_id'] ?? 0);
    $cname  = clean($_POST['course_name'] ?? '');
    $credit = (int)($_POST['credit'] ?? 3);
    $dept   = (int)($_POST['dept_id']    ?? 0);
    if (!$cname) $errors[] = 'Course name required.';
    if (empty($errors)) {
        if ($cid) {
            $s = $conn->prepare("UPDATE Course SET course_name=?,credit=?,dept_id=? WHERE course_id=?");
            $s->bind_param('siii',$cname,$credit,$dept,$cid);
        } else {
            $s = $conn->prepare("INSERT INTO Course (course_name,credit,dept_id) VALUES (?,?,?)");
            $s->bind_param('sii',$cname,$credit,$dept);
        }
        $s->execute(); $s->close();
        setFlash('success','Course saved.');
        redirect(BASE_URL.'pages/admin/courses.php');
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Course WHERE course_id=?");
    $r->bind_param('i',$id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

$courses = $conn->query(
    "SELECT c.*, d.dept_name,
            (SELECT COUNT(*) FROM Enrollment e WHERE e.course_id=c.course_id) AS enrolled
     FROM Course c
     LEFT JOIN Department d ON c.dept_id=d.dept_id
     ORDER BY c.course_id DESC"
);

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h4><i class="bi bi-book me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Course</h4>
  <a href="<?= BASE_URL ?>pages/admin/courses.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if(!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>
<div class="card"><div class="card-body p-4">
<form method="POST">
  <input type="hidden" name="course_id" value="<?= $editData['course_id'] ?? '' ?>">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Course Name *</label>
      <input type="text" name="course_name" class="form-control" required
             value="<?= htmlspecialchars($editData['course_name'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Credit Hours</label>
      <input type="number" name="credit" class="form-control" min="1" max="6"
             value="<?= $editData['credit'] ?? 3 ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Department</label>
      <select name="dept_id" class="form-select">
        <option value="">-- Select --</option>
        <?php $depts->data_seek(0); while($d=$depts->fetch_assoc()): ?>
          <option value="<?= $d['dept_id'] ?>"
            <?= (($editData['dept_id']??'')==$d['dept_id']?'selected':'') ?>>
            <?= htmlspecialchars($d['dept_name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?> Course
    </button>
    <a href="<?= BASE_URL ?>pages/admin/courses.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<div class="page-header">
  <h4><i class="bi bi-book me-2"></i>Courses</h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Add Course</a>
</div>
<div class="card"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Course Name</th><th>Credits</th><th>Department</th><th>Enrolled</th><th>Actions</th></tr></thead>
  <tbody>
    <?php $i=1; while($c=$courses->fetch_assoc()): ?>
    <tr>
      <td><?= $i++ ?></td>
      <td class="fw-semibold"><?= htmlspecialchars($c['course_name']) ?></td>
      <td><span class="badge bg-secondary"><?= $c['credit'] ?> cr</span></td>
      <td><?= htmlspecialchars($c['dept_name'] ?? '—') ?></td>
      <td><span class="badge bg-primary"><?= $c['enrolled'] ?></span></td>
      <td>
        <a href="?action=edit&id=<?= $c['course_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
          <i class="bi bi-pencil"></i></a>
        <a href="?action=delete&id=<?= $c['course_id'] ?>" class="btn btn-sm btn-outline-danger"
           data-confirm="Delete this course?">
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
