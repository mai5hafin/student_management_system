<?php
// ============================================================
//  pages/admin/teachers.php — Teacher CRUD
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Teacher Management';
$activeMenu = 'teachers';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

$depts = $conn->query("SELECT dept_id, dept_name FROM Department ORDER BY dept_name");

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Users WHERE teacher_id=$id");
    $conn->query("DELETE FROM Teacher WHERE teacher_id=$id");
    setFlash('success','Teacher deleted.');
    redirect(BASE_URL.'pages/admin/teachers.php');
}

// ── SAVE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid   = (int)($_POST['teacher_id'] ?? 0);
    $name  = clean($_POST['name']    ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone = clean($_POST['phone']   ?? '');
    $dept  = (int)($_POST['dept_id'] ?? 0);
    $uname = clean($_POST['username'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$name)  $errors[] = 'Name required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (!$tid && !$uname) $errors[] = 'Username required for new teacher.';
    if (!$tid && strlen($pass) < 6) $errors[] = 'Password min 6 chars for new teacher.';

    if (empty($errors)) {
        if ($tid) {
            $s = $conn->prepare(
                "UPDATE Teacher SET name=?,email=?,phone=?,dept_id=? WHERE teacher_id=?");
            $s->bind_param('sssii',$name,$email,$phone,$dept,$tid);
            $s->execute(); $s->close();
            setFlash('success','Teacher updated.');
        } else {
            $conn->begin_transaction();
            try {
                $s = $conn->prepare(
                    "INSERT INTO Teacher (name,email,phone,dept_id) VALUES (?,?,?,?)");
                $s->bind_param('sssi',$name,$email,$phone,$dept);
                $s->execute();
                $newTid = $conn->insert_id; $s->close();

                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $u = $conn->prepare(
                    "INSERT INTO Users (username,email,password,role,teacher_id)
                     VALUES (?,?,'$hash','Teacher',?)");
                $u->bind_param('ssi',$uname,$email,$newTid);
                $u->execute(); $u->close();
                $conn->commit();
                setFlash('success','Teacher added with login.');
            } catch(Exception $e) {
                $conn->rollback();
                $errors[] = $e->getMessage();
            }
        }
        if (empty($errors)) redirect(BASE_URL.'pages/admin/teachers.php');
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Teacher WHERE teacher_id=?");
    $r->bind_param('i',$id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

$search = clean($_GET['search'] ?? '');
$where  = $search ? "WHERE t.name LIKE '%$search%' OR t.email LIKE '%$search%'" : '';
$baseSql = "SELECT t.*, d.dept_name FROM Teacher t
            LEFT JOIN Department d ON t.dept_id=d.dept_id $where ORDER BY t.teacher_id DESC";
[$teachers, $totalPages, $curPage] = paginate($conn, $baseSql, 10);

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-header">
  <h4><i class="bi bi-person-badge me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Teacher</h4>
  <a href="<?= BASE_URL ?>pages/admin/teachers.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php if(!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>
<div class="card"><div class="card-body p-4">
<form method="POST">
  <input type="hidden" name="teacher_id" value="<?= $editData['teacher_id'] ?? '' ?>">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Full Name *</label>
      <input type="text" name="name" class="form-control" required
             value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" required
             value="<?= htmlspecialchars($editData['email'] ?? '') ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Phone</label>
      <input type="text" name="phone" class="form-control"
             value="<?= htmlspecialchars($editData['phone'] ?? '') ?>">
    </div>
    <div class="col-md-6">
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
    <?php if ($action === 'add'): ?>
    <div class="col-md-6">
      <label class="form-label">Username *</label>
      <input type="text" name="username" class="form-control" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Password * (min 6 chars)</label>
      <input type="password" name="password" class="form-control" minlength="6" required>
    </div>
    <?php endif; ?>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?> Teacher
    </button>
    <a href="<?= BASE_URL ?>pages/admin/teachers.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<div class="page-header">
  <h4><i class="bi bi-person-badge me-2"></i>Teachers</h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Add Teacher</a>
</div>
<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="search" class="form-control form-control-sm"
             placeholder="Search name or email…" value="<?= htmlspecialchars($search) ?>"
             style="max-width:300px">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
      <?php if($search): ?><a href="?" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Actions</th></tr></thead>
      <tbody>
        <?php $i=1; while($t=$teachers->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($t['name']) ?></td>
          <td><?= htmlspecialchars($t['email']) ?></td>
          <td><?= htmlspecialchars($t['phone'] ?? '—') ?></td>
          <td><span class="badge" style="background:#e6f4ea;color:#0f9d58">
            <?= htmlspecialchars($t['dept_name'] ?? '—') ?></span></td>
          <td>
            <a href="?action=edit&id=<?= $t['teacher_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
              <i class="bi bi-pencil"></i></a>
            <a href="?action=delete&id=<?= $t['teacher_id'] ?>" class="btn btn-sm btn-outline-danger"
               data-confirm="Delete this teacher?">
              <i class="bi bi-trash"></i></a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php if($totalPages > 1): ?>
    <div class="d-flex justify-content-center py-3">
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for($p=1;$p<=$totalPages;$p++): ?>
        <li class="page-item <?= $p==$curPage?'active':'' ?>">
          <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a>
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
</body></html>
