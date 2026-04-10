<?php
// ============================================================
//  pages/admin/enrollments.php — Enrollment CRUD
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Enrollment Management';
$activeMenu = 'enrollments';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

$students = $conn->query("SELECT student_id, name FROM Student ORDER BY name");
$courses  = $conn->query("SELECT course_id, course_name FROM Course ORDER BY course_name");

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Enrollment WHERE enrollment_id=$id");
    setFlash('success', 'Enrollment removed.');
    redirect(BASE_URL . 'pages/admin/enrollments.php');
}

// ── SAVE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eid      = (int)($_POST['enrollment_id'] ?? 0);
    $stu_id   = (int)($_POST['student_id']    ?? 0);
    $cou_id   = (int)($_POST['course_id']     ?? 0);
    $semester = clean($_POST['semester']      ?? '');
    $year     = (int)($_POST['year']          ?? date('Y'));

    if (!$stu_id)   $errors[] = 'Please select a student.';
    if (!$cou_id)   $errors[] = 'Please select a course.';
    if (!$semester) $errors[] = 'Semester is required.';

    // Prevent duplicate enrollment
    if (empty($errors) && !$eid) {
        $chk = $conn->prepare(
            "SELECT enrollment_id FROM Enrollment
             WHERE student_id=? AND course_id=? AND semester=? AND year=?"
        );
        $chk->bind_param('iisi', $stu_id, $cou_id, $semester, $year);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0)
            $errors[] = 'This student is already enrolled in that course for the same semester/year.';
        $chk->close();
    }

    if (empty($errors)) {
        if ($eid) {
            $s = $conn->prepare(
                "UPDATE Enrollment SET student_id=?,course_id=?,semester=?,year=?
                 WHERE enrollment_id=?"
            );
            $s->bind_param('iisii', $stu_id, $cou_id, $semester, $year, $eid);
        } else {
            $s = $conn->prepare(
                "INSERT INTO Enrollment (student_id,course_id,semester,year) VALUES (?,?,?,?)"
            );
            $s->bind_param('iisi', $stu_id, $cou_id, $semester, $year);
        }
        $s->execute(); $s->close();
        setFlash('success', 'Enrollment saved successfully.');
        redirect(BASE_URL . 'pages/admin/enrollments.php');
    }
}

// ── EDIT LOAD ──────────────────────────────────────────────
$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Enrollment WHERE enrollment_id=?");
    $r->bind_param('i', $id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

// ── LIST ───────────────────────────────────────────────────
$search  = clean($_GET['search'] ?? '');
$filter_course = (int)($_GET['course_id'] ?? 0);
$where   = "WHERE 1=1";
if ($search)        $where .= " AND (st.name LIKE '%$search%' OR c.course_name LIKE '%$search%')";
if ($filter_course) $where .= " AND e.course_id=$filter_course";

$baseSql = "SELECT e.*, st.name AS student_name, c.course_name
            FROM Enrollment e
            JOIN Student st ON e.student_id = st.student_id
            JOIN Course  c  ON e.course_id  = c.course_id
            $where ORDER BY e.enrollment_id DESC";
[$enrollments, $totalPages, $curPage] = paginate($conn, $baseSql, 15);

$allCourses = $conn->query("SELECT course_id, course_name FROM Course ORDER BY course_name");

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ── FORM ─────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-journal-plus me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Enrollment</h4>
  <a href="<?= BASE_URL ?>pages/admin/enrollments.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<div class="card"><div class="card-body p-4">
<form method="POST">
  <input type="hidden" name="enrollment_id" value="<?= $editData['enrollment_id'] ?? '' ?>">
  <div class="row g-3">
    <div class="col-md-6">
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
      <label class="form-label">Course *</label>
      <select name="course_id" class="form-select" required>
        <option value="">-- Select Course --</option>
        <?php if ($courses) { $courses->data_seek(0); while($c=$courses->fetch_assoc()): ?>
          <option value="<?= $c['course_id'] ?>"
            <?= (($editData['course_id']??'')==$c['course_id']?'selected':'') ?>>
            <?= htmlspecialchars($c['course_name']) ?></option>
        <?php endwhile; } ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Semester *</label>
      <select name="semester" class="form-select" required>
        <option value="">-- Select --</option>
        <?php foreach(['Fall','Spring','Summer'] as $sem): ?>
          <option value="<?= $sem ?>"
            <?= (($editData['semester']??'')===$sem?'selected':'') ?>><?= $sem ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Year *</label>
      <input type="number" name="year" class="form-control"
             min="2000" max="2099"
             value="<?= $editData['year'] ?? date('Y') ?>" required>
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Enroll' ?> Student
    </button>
    <a href="<?= BASE_URL ?>pages/admin/enrollments.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<!-- ── LIST ─────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-journal-plus me-2"></i>Enrollments</h4>
  <a href="?action=add" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-circle me-1"></i>Enroll Student</a>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Search student or course…"
               value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-md-4">
        <select name="course_id" class="form-select form-select-sm">
          <option value="">All Courses</option>
          <?php if ($allCourses) while($c=$allCourses->fetch_assoc()): ?>
            <option value="<?= $c['course_id'] ?>"
              <?= ($filter_course==$c['course_id']?'selected':'') ?>>
              <?= htmlspecialchars($c['course_name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filter</button>
        <a href="?" class="btn btn-sm btn-outline-secondary">Clear</a>
      </div>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th><th>Student</th><th>Course</th>
            <th>Semester</th><th>Year</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; while($e=$enrollments->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($e['student_name']) ?></td>
            <td><?= htmlspecialchars($e['course_name']) ?></td>
            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($e['semester']) ?></span></td>
            <td><?= $e['year'] ?></td>
            <td>
              <a href="?action=edit&id=<?= $e['enrollment_id'] ?>"
                 class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-pencil"></i></a>
              <a href="?action=delete&id=<?= $e['enrollment_id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 data-confirm="Remove this enrollment?">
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
             href="?search=<?= urlencode($search) ?>&course_id=<?= $filter_course ?>&page=<?= $p ?>">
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
</body></html>
