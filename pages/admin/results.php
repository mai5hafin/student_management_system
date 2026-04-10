<?php
// ============================================================
//  pages/admin/results.php — Result Entry & Management
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Result Management';
$activeMenu = 'results';
$action     = $_GET['action'] ?? 'list';
$id         = (int)($_GET['id'] ?? 0);
$errors     = [];

// ── DELETE ─────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $conn->query("DELETE FROM Result WHERE result_id=$id");
    setFlash('success', 'Result deleted.');
    redirect(BASE_URL . 'pages/admin/results.php');
}

// ── BULK SAVE (marks entry form) ───────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_save'])) {
    $marks_arr = $_POST['marks'] ?? [];
    $saved = 0;
    foreach ($marks_arr as $result_id => $marks) {
        $marks = (float)$marks;
        if ($marks < 0) $marks = 0;
        if ($marks > 100) $marks = 100;
        $stmt = $conn->prepare("UPDATE Result SET marks=? WHERE result_id=?");
        $stmt->bind_param('di', $marks, $result_id);
        $stmt->execute(); $stmt->close();
        $saved++;
    }
    setFlash('success', "$saved result(s) updated. Grades auto-calculated by trigger.");
    redirect(BASE_URL . 'pages/admin/results.php');
}

// ── SINGLE ADD / EDIT ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['bulk_save'])) {
    $rid    = (int)($_POST['result_id']  ?? 0);
    $stu_id = (int)($_POST['student_id'] ?? 0);
    $cou_id = (int)($_POST['course_id']  ?? 0);
    $marks  = (float)($_POST['marks']    ?? 0);

    if (!$stu_id)           $errors[] = 'Select a student.';
    if (!$cou_id)           $errors[] = 'Select a course.';
    if ($marks < 0 || $marks > 100) $errors[] = 'Marks must be 0–100.';

    if (empty($errors)) {
        if ($rid) {
            $s = $conn->prepare("UPDATE Result SET student_id=?,course_id=?,marks=? WHERE result_id=?");
            $s->bind_param('iidi', $stu_id, $cou_id, $marks, $rid);
        } else {
            // Check duplicate
            $chk = $conn->prepare(
                "SELECT result_id FROM Result WHERE student_id=? AND course_id=?");
            $chk->bind_param('ii', $stu_id, $cou_id); $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $errors[] = 'Result already exists for this student/course. Use Edit.';
            } else {
                $s = $conn->prepare(
                    "INSERT INTO Result (student_id,course_id,marks) VALUES (?,?,?)");
                $s->bind_param('iid', $stu_id, $cou_id, $marks);
            }
            $chk->close();
        }
        if (empty($errors)) {
            $s->execute(); $s->close();
            setFlash('success', 'Result saved. Grade auto-assigned by trigger.');
            redirect(BASE_URL . 'pages/admin/results.php');
        }
    }
}

// ── EDIT LOAD ──────────────────────────────────────────────
$editData = null;
if ($action === 'edit' && $id) {
    $r = $conn->prepare("SELECT * FROM Result WHERE result_id=?");
    $r->bind_param('i', $id); $r->execute();
    $editData = $r->get_result()->fetch_assoc(); $r->close();
}

// ── BULK ENTRY: load enrolled students for a course ────────
$bulk_course = (int)($_GET['bulk_course'] ?? 0);
$bulkStudents = null;
if ($action === 'bulk' && $bulk_course) {
    $bulkStudents = $conn->query(
        "SELECT s.student_id, s.name,
                r.result_id, COALESCE(r.marks,0) AS marks, r.grade
         FROM Enrollment e
         JOIN Student s ON e.student_id = s.student_id
         LEFT JOIN Result r ON r.student_id=s.student_id AND r.course_id=$bulk_course
         WHERE e.course_id=$bulk_course
         ORDER BY s.name"
    );
}

// ── LIST ───────────────────────────────────────────────────
$search = clean($_GET['search'] ?? '');
$where  = $search
    ? "WHERE s.name LIKE '%$search%' OR c.course_name LIKE '%$search%'"
    : '';
$baseSql = "SELECT r.result_id, s.name AS student_name, c.course_name, r.marks, r.grade
            FROM Result r
            JOIN Student s ON r.student_id=s.student_id
            JOIN Course  c ON r.course_id =c.course_id
            $where ORDER BY r.result_id DESC";
[$results, $totalPages, $curPage] = paginate($conn, $baseSql, 15);

$students = $conn->query("SELECT student_id, name FROM Student ORDER BY name");
$courses  = $conn->query("SELECT course_id, course_name FROM Course ORDER BY course_name");

require_once ROOT . '/includes/layout.php';
?>

<?php if ($action === 'bulk'): ?>
<!-- ── BULK MARKS ENTRY ──────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-pencil-square me-2"></i>Bulk Marks Entry</h4>
  <a href="<?= BASE_URL ?>pages/admin/results.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<!-- Course selector -->
<div class="card mb-3"><div class="card-body">
  <form method="GET" class="d-flex gap-2 align-items-end">
    <input type="hidden" name="action" value="bulk">
    <div>
      <label class="form-label mb-1 fw-semibold">Select Course</label>
      <select name="bulk_course" class="form-select" required onchange="this.form.submit()">
        <option value="">-- Choose Course --</option>
        <?php if ($courses) { $courses->data_seek(0); while($c=$courses->fetch_assoc()): ?>
          <option value="<?= $c['course_id'] ?>"
            <?= ($bulk_course==$c['course_id']?'selected':'') ?>>
            <?= htmlspecialchars($c['course_name']) ?></option>
        <?php endwhile; } ?>
      </select>
    </div>
  </form>
</div></div>

<?php if ($bulk_course && $bulkStudents): ?>
<div class="card"><div class="card-body p-0">
<form method="POST">
  <input type="hidden" name="bulk_save" value="1">
  <div class="table-wrapper">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>#</th><th>Student Name</th>
          <th>Marks <small class="text-muted">(0–100)</small></th>
          <th>Grade Preview</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php $i=1; while($s=$bulkStudents->fetch_assoc()):
          $rid = $s['result_id'] ?? '';
        ?>
        <tr>
          <td><?= $i++ ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($s['name']) ?></td>
          <td style="width:160px">
            <?php if ($rid): ?>
              <input type="number" name="marks[<?= $rid ?>]"
                     class="form-control form-control-sm marks-input"
                     data-id="<?= $rid ?>"
                     value="<?= $s['marks'] ?>"
                     min="0" max="100" step="0.01">
            <?php else: ?>
              <span class="text-muted small">Not enrolled in result yet —
                <a href="?action=add">Add individually</a></span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($rid):
              $g = $s['grade'] ?? 'F';
              $gClass = match($g) {
                'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm',
                'C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'
              }; ?>
              <span class="grade-badge grade-<?= $gClass ?>" id="gradePreview_<?= $rid ?>">
                <?= $g ?>
              </span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($rid): ?>
              <span class="badge bg-success">Has Result</span>
            <?php else: ?>
              <span class="badge bg-warning text-dark">No Result</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-save me-1"></i>Save All Marks
    </button>
  </div>
</form>
</div></div>
<?php endif; ?>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- ── SINGLE ADD/EDIT ───────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-award me-2"></i><?= $action==='edit'?'Edit':'Add' ?> Result</h4>
  <a href="<?= BASE_URL ?>pages/admin/results.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3">
    <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<div class="card"><div class="card-body p-4" style="max-width:600px">
<form method="POST">
  <input type="hidden" name="result_id" value="<?= $editData['result_id'] ?? '' ?>">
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
    <div class="col-12">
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
      <label class="form-label">Marks (0–100) *</label>
      <input type="number" name="marks" id="marksField" class="form-control"
             min="0" max="100" step="0.01"
             value="<?= $editData['marks'] ?? '' ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Grade Preview</label>
      <div id="singleGradePreview" class="mt-1">
        <span class="grade-badge grade-F fs-5">—</span>
      </div>
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-save me-1"></i><?= $action==='edit'?'Update':'Save' ?> Result
    </button>
    <a href="<?= BASE_URL ?>pages/admin/results.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
</div></div>

<?php else: ?>
<!-- ── LIST ─────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-award me-2"></i>Results</h4>
  <div class="d-flex gap-2">
    <a href="?action=bulk" class="btn btn-success btn-sm">
      <i class="bi bi-pencil-square me-1"></i>Bulk Entry</a>
    <a href="?action=add" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-circle me-1"></i>Add Result</a>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="search" class="form-control form-control-sm"
             placeholder="Search student or course…"
             value="<?= htmlspecialchars($search) ?>" style="max-width:300px">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
      <?php if($search): ?><a href="?" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr><th>#</th><th>Student</th><th>Course</th><th>Marks</th><th>Grade</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php $i=1; while($r=$results->fetch_assoc()):
            $g = $r['grade'] ?? 'F';
            $gClass = match($g){
              'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm',
              'C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'
            }; ?>
          <tr>
            <td><?= $i++ ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($r['student_name']) ?></td>
            <td><?= htmlspecialchars($r['course_name']) ?></td>
            <td>
              <div class="progress" style="height:6px;width:80px;display:inline-block;vertical-align:middle">
                <div class="progress-bar" style="width:<?= $r['marks'] ?>%;
                  background:<?= $r['marks']>=60?'#0f9d58':'#e53935' ?>"></div>
              </div>
              <span class="ms-1"><?= $r['marks'] ?></span>
            </td>
            <td><span class="grade-badge grade-<?= $gClass ?>"><?= $g ?></span></td>
            <td>
              <a href="?action=edit&id=<?= $r['result_id'] ?>"
                 class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-pencil"></i></a>
              <a href="?action=delete&id=<?= $r['result_id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 data-confirm="Delete this result?">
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
// Live grade preview for single add/edit form
const mf = document.getElementById('marksField');
if (mf) {
    function updateSingleGrade() {
        const m = parseFloat(mf.value) || 0;
        let g = 'F', cls = 'F';
        if      (m >= 80) { g='A+'; cls='Ap'; }
        else if (m >= 75) { g='A';  cls='A';  }
        else if (m >= 70) { g='A-'; cls='Am'; }
        else if (m >= 65) { g='B+'; cls='Bp'; }
        else if (m >= 60) { g='B';  cls='B';  }
        else if (m >= 55) { g='B-'; cls='Bm'; }
        else if (m >= 50) { g='C+'; cls='Cp'; }
        else if (m >= 45) { g='C';  cls='C';  }
        else if (m >= 40) { g='D';  cls='D';  }
        const el = document.querySelector('#singleGradePreview span');
        if (el) {
            el.textContent = g;
            el.className = 'grade-badge grade-' + cls + ' fs-5';
        }
    }
    mf.addEventListener('input', updateSingleGrade);
    updateSingleGrade();
}
</script>
</body></html>
