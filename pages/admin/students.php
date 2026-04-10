<?php
// ============================================================
//  pages/admin/students.php — Student CRUD
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Student Management';
$activeMenu = 'students';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$search     = clean($_GET['search'] ?? '');
$errors     = [];

$depts = $conn->query("SELECT dept_id, dept_name FROM Department ORDER BY dept_name");

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    // Also delete user account
    $conn->query("DELETE FROM Users WHERE student_id=$id");
    $conn->query("DELETE FROM Student WHERE student_id=$id");
    setFlash('success', 'Student deleted successfully.');
    redirect(BASE_URL . 'pages/admin/students.php');
}

// ── SAVE (Add / Edit) ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid    = (int)($_POST['student_id'] ?? 0);
    $name   = clean($_POST['name']   ?? '');
    $gender = clean($_POST['gender'] ?? '');
    $dob    = clean($_POST['dob']    ?? '');
    $phone  = clean($_POST['phone']  ?? '');
    $email  = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $addr   = clean($_POST['address']  ?? '');
    $dept   = (int)($_POST['dept_id']  ?? 0);

    if (!$name)  $errors[] = 'Name required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (!$dept)  $errors[] = 'Department required.';

    // Photo
    $photo = $_POST['existing_photo'] ?? 'default.png';
    if (!empty($_FILES['photo']['name'])) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($_FILES['photo']['type'], $allowed)) {
            $errors[] = 'Invalid photo type.';
        } elseif ($_FILES['photo']['size'] > 2*1024*1024) {
            $errors[] = 'Photo max 2MB.';
        } else {
            $ext   = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photo = 'student_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_PATH . $photo);
        }
    }

    if (empty($errors)) {
        if ($sid) {
            $stmt = $conn->prepare(
                "UPDATE Student SET name=?,gender=?,date_of_birth=?,phone=?,email=?,
                 address=?,photo=?,dept_id=? WHERE student_id=?"
            );
            $stmt->bind_param('sssssssii', $name,$gender,$dob,$phone,$email,$addr,$photo,$dept,$sid);
            $stmt->execute(); $stmt->close();
            setFlash('success', 'Student updated successfully.');
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO Student (name,gender,date_of_birth,phone,email,address,photo,dept_id)
                 VALUES (?,?,?,?,?,?,?,?)"
            );
            $stmt->bind_param('sssssssi', $name,$gender,$dob,$phone,$email,$addr,$photo,$dept);
            $stmt->execute(); $stmt->close();
            setFlash('success', 'Student added successfully.');
        }
        redirect(BASE_URL . 'pages/admin/students.php');
    }
}

// ── EDIT LOAD ──────────────────────────────────────────────
$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Student WHERE student_id=?");
    $r->bind_param('i',$id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

// ── LIST (with search + pagination) ───────────────────────
$where = $search
    ? "WHERE s.name LIKE '%$search%' OR s.email LIKE '%$search%' OR d.dept_name LIKE '%$search%'"
    : '';
$baseSql = "SELECT s.*, d.dept_name FROM Student s
            LEFT JOIN Department d ON s.dept_id=d.dept_id $where
            ORDER BY s.student_id DESC";
[$students, $totalPages, $curPage] = paginate($conn, $baseSql, 10);

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ── ADD / EDIT FORM ──────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-person-<?= $action==='edit'?'gear':'plus' ?> me-2"></i>
      <?= $action==='edit' ? 'Edit Student' : 'Add Student' ?></h4>
  <a href="<?= BASE_URL ?>pages/admin/students.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<div class="card">
<div class="card-body p-4">
<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="student_id" value="<?= $editData['student_id'] ?? '' ?>">
  <input type="hidden" name="existing_photo" value="<?= htmlspecialchars($editData['photo'] ?? 'default.png') ?>">

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Full Name *</label>
      <input type="text" name="name" class="form-control" required
             value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Gender</label>
      <select name="gender" class="form-select">
        <option value="">Select</option>
        <?php foreach(['Male','Female','Other'] as $g): ?>
          <option value="<?= $g ?>" <?= (($editData['gender']??'')===$g?'selected':'') ?>><?= $g ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Date of Birth</label>
      <input type="date" name="dob" class="form-control"
             value="<?= $editData['date_of_birth'] ?? '' ?>">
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
      <label class="form-label">Department *</label>
      <select name="dept_id" class="form-select" required>
        <option value="">-- Select --</option>
        <?php $depts->data_seek(0); while($d=$depts->fetch_assoc()): ?>
          <option value="<?= $d['dept_id'] ?>"
            <?= (($editData['dept_id']??'')==$d['dept_id']?'selected':'') ?>>
            <?= htmlspecialchars($d['dept_name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Address</label>
      <input type="text" name="address" class="form-control"
             value="<?= htmlspecialchars($editData['address'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Profile Photo</label>
      <?php
      $existingPhoto = $editData['photo'] ?? 'default.png';
      $previewSrc = ($existingPhoto && $existingPhoto !== 'default.png')
          ? UPLOAD_URL . htmlspecialchars($existingPhoto)
          : BASE_URL . 'images/default.png';
      ?>
      <div class="mb-2">
        <img src="<?= $previewSrc ?>" id="photoPreview"
             style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #1a73e8">
      </div>
      <input type="file" name="photo" id="photoInput" class="form-control" accept="image/*">
      <small class="text-muted">Max 2MB. Leave blank to keep existing.</small>
    </div>
  </div>

  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?> Student
    </button>
    <a href="<?= BASE_URL ?>pages/admin/students.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div>
</div>

<?php else: ?>
<!-- ── LIST ─────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-people me-2"></i>Students
    <span class="badge bg-primary ms-2"><?= $totalStudents ?? '' ?></span>
  </h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Add Student</a>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="search" class="form-control form-control-sm"
             placeholder="Search by name, email, department…"
             value="<?= htmlspecialchars($search) ?>" style="max-width:300px">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
      <?php if($search): ?><a href="?" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-wrapper">
      <table class="table table-hover mb-0" id="dataTable">
        <thead>
          <tr>
            <th>#</th><th>Photo</th><th>Name</th><th>Email</th>
            <th>Phone</th><th>Department</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; while($s = $students->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td>
              <?php
              $src = ($s['photo'] && $s['photo'] !== 'default.png')
                   ? UPLOAD_URL . htmlspecialchars($s['photo'])
                   : BASE_URL . 'images/default.png';
              ?>
              <img src="<?= $src ?>" style="width:38px;height:38px;border-radius:50%;object-fit:cover">
            </td>
            <td class="fw-semibold"><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td><?= htmlspecialchars($s['phone'] ?? '—') ?></td>
            <td><span class="badge" style="background:#e8f0fe;color:#1a73e8">
              <?= htmlspecialchars($s['dept_name'] ?? '—') ?></span></td>
            <td>
              <a href="?action=edit&id=<?= $s['student_id'] ?>"
                 class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-pencil"></i></a>
              <a href="?action=delete&id=<?= $s['student_id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 data-confirm="Delete this student? This cannot be undone.">
                <i class="bi bi-trash"></i></a>
            </td>
          </tr>
          <?php endwhile; ?>
          <?php if($students->num_rows === 0): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No students found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if($totalPages > 1): ?>
    <div class="d-flex justify-content-center py-3">
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for($p=1; $p<=$totalPages; $p++): ?>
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
<script>
// Photo preview on edit form
const photoInput = document.getElementById('photoInput');
if (photoInput) {
  photoInput.addEventListener('change', function() {
    const f = this.files[0];
    if (f) {
      const r = new FileReader();
      r.onload = e => document.getElementById('photoPreview').src = e.target.result;
      r.readAsDataURL(f);
    }
  });
}
</script>
</body></html>
