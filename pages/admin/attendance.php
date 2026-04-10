<?php
// ============================================================
//  pages/admin/attendance.php — Attendance Management
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Attendance Management';
$activeMenu = 'attendance';
$action     = $_GET['action'] ?? 'list';

$courses = $conn->query("SELECT course_id, course_name FROM Course ORDER BY course_name");

// ── BULK SAVE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_attendance'])) {
    $course_id = (int)($_POST['course_id'] ?? 0);
    $date      = clean($_POST['date'] ?? '');
    $statuses  = $_POST['status'] ?? [];

    if ($course_id && $date) {
        foreach ($statuses as $student_id => $status) {
            $student_id = (int)$student_id;
            $status     = in_array($status, ['Present','Absent']) ? $status : 'Absent';

            // Upsert: update if exists, insert if not
            $chk = $conn->prepare(
                "SELECT attendance_id FROM Attendance
                 WHERE student_id=? AND course_id=? AND date=?"
            );
            $chk->bind_param('iis', $student_id, $course_id, $date);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();

            if ($existing) {
                $u = $conn->prepare(
                    "UPDATE Attendance SET status=?
                     WHERE student_id=? AND course_id=? AND date=?"
                );
                $u->bind_param('siis', $status, $student_id, $course_id, $date);
                $u->execute(); $u->close();
            } else {
                $ins = $conn->prepare(
                    "INSERT INTO Attendance (student_id,course_id,date,status) VALUES (?,?,?,?)"
                );
                $ins->bind_param('iiss', $student_id, $course_id, $date, $status);
                $ins->execute(); $ins->close();
            }
        }
        setFlash('success', 'Attendance saved for ' . date('d M Y', strtotime($date)) . '.');
        redirect(BASE_URL . 'pages/admin/attendance.php?action=mark'
                 . '&course_id=' . $course_id . '&date=' . $date);
    }
}

// ── Load students for mark form ────────────────────────────
$mark_course = (int)($_GET['course_id'] ?? 0);
$mark_date   = clean($_GET['date'] ?? date('Y-m-d'));
$markStudents = null;

if ($action === 'mark' && $mark_course) {
    $markStudents = $conn->query(
        "SELECT s.student_id, s.name,
                COALESCE(a.status,'Absent') AS status
         FROM Enrollment e
         JOIN Student s ON e.student_id = s.student_id
         LEFT JOIN Attendance a
               ON a.student_id=s.student_id
              AND a.course_id=$mark_course
              AND a.date='$mark_date'
         WHERE e.course_id=$mark_course
         ORDER BY s.name"
    );
}

// ── LIST: attendance log with filters ─────────────────────
$filter_course  = (int)($_GET['filter_course'] ?? 0);
$filter_student = (int)($_GET['filter_student'] ?? 0);
$filter_date    = clean($_GET['filter_date'] ?? '');
$search         = clean($_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($filter_course)  $where .= " AND a.course_id=$filter_course";
if ($filter_student) $where .= " AND a.student_id=$filter_student";
if ($filter_date)    $where .= " AND a.date='$filter_date'";
if ($search)         $where .= " AND (s.name LIKE '%$search%' OR c.course_name LIKE '%$search%')";

$baseSql = "SELECT a.attendance_id, s.name AS student_name,
                   c.course_name, a.date, a.status
            FROM Attendance a
            JOIN Student s ON a.student_id = s.student_id
            JOIN Course  c ON a.course_id  = c.course_id
            $where ORDER BY a.date DESC, s.name";
[$attendances, $totalPages, $curPage] = paginate($conn, $baseSql, 20);

$allStudents = $conn->query("SELECT student_id, name FROM Student ORDER BY name");

require_once ROOT . '/includes/layout.php';
?>

<!-- ── Tabs ────────────────────────────────────────────── -->
<div class="page-header">
  <h4><i class="bi bi-calendar-check me-2"></i>Attendance Management</h4>
</div>

<ul class="nav nav-tabs mb-4">
  <li class="nav-item">
    <a class="nav-link <?= $action==='mark'?'active':'' ?>"
       href="?action=mark">
      <i class="bi bi-pencil-square me-1"></i>Mark Attendance</a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $action==='list'?'active':'' ?>"
       href="?action=list">
      <i class="bi bi-list-check me-1"></i>Attendance Log</a>
  </li>
</ul>

<?php if ($action === 'mark'): ?>
<!-- ── MARK ATTENDANCE ──────────────────────────────────── -->
<div class="card mb-3"><div class="card-header fw-semibold">
  <i class="bi bi-funnel me-1"></i>Select Course & Date
</div><div class="card-body">
  <form method="GET" class="row g-3 align-items-end">
    <input type="hidden" name="action" value="mark">
    <div class="col-md-5">
      <label class="form-label">Course *</label>
      <select name="course_id" class="form-select" required>
        <option value="">-- Select Course --</option>
        <?php if ($courses) { $courses->data_seek(0); while($c=$courses->fetch_assoc()): ?>
          <option value="<?= $c['course_id'] ?>"
            <?= ($mark_course==$c['course_id']?'selected':'') ?>>
            <?= htmlspecialchars($c['course_name']) ?></option>
        <?php endwhile; } ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Date *</label>
      <input type="date" name="date" class="form-control"
             value="<?= htmlspecialchars($mark_date) ?>" required>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-search me-1"></i>Load Students
      </button>
    </div>
  </form>
</div></div>

<?php if ($mark_course && $markStudents && $markStudents->num_rows > 0): ?>
<div class="card"><div class="card-body p-0">
<form method="POST">
  <input type="hidden" name="bulk_attendance" value="1">
  <input type="hidden" name="course_id" value="<?= $mark_course ?>">
  <input type="hidden" name="date" value="<?= htmlspecialchars($mark_date) ?>">

  <!-- Quick actions -->
  <div class="p-3 border-bottom d-flex gap-2">
    <button type="button" class="btn btn-sm btn-success" onclick="markAll('Present')">
      <i class="bi bi-check-all me-1"></i>Mark All Present
    </button>
    <button type="button" class="btn btn-sm btn-danger" onclick="markAll('Absent')">
      <i class="bi bi-x-circle me-1"></i>Mark All Absent
    </button>
    <span class="ms-auto text-muted small align-self-center">
      Date: <strong><?= date('d M Y', strtotime($mark_date)) ?></strong>
    </span>
  </div>

  <div class="table-wrapper">
    <table class="table table-hover mb-0">
      <thead>
        <tr><th>#</th><th>Student Name</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php $i=1; while($s=$markStudents->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($s['name']) ?></td>
          <td>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input attend-radio" type="radio"
                       name="status[<?= $s['student_id'] ?>]"
                       id="p_<?= $s['student_id'] ?>"
                       value="Present"
                       <?= ($s['status']==='Present'?'checked':'') ?>>
                <label class="form-check-label text-success fw-semibold"
                       for="p_<?= $s['student_id'] ?>">
                  <i class="bi bi-check-circle"></i> Present
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input attend-radio" type="radio"
                       name="status[<?= $s['student_id'] ?>]"
                       id="a_<?= $s['student_id'] ?>"
                       value="Absent"
                       <?= ($s['status']==='Absent'?'checked':'') ?>>
                <label class="form-check-label text-danger fw-semibold"
                       for="a_<?= $s['student_id'] ?>">
                  <i class="bi bi-x-circle"></i> Absent
                </label>
              </div>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-save me-1"></i>Save Attendance
    </button>
  </div>
</form>
</div></div>
<?php elseif ($mark_course): ?>
  <div class="alert alert-info">No students enrolled in this course yet.</div>
<?php endif; ?>

<?php else: ?>
<!-- ── ATTENDANCE LOG ────────────────────────────────────── -->
<div class="card">
  <div class="card-header">
    <form method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="action" value="list">
      <div class="col-md-3">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Search name or course…"
               value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-md-3">
        <select name="filter_course" class="form-select form-select-sm">
          <option value="">All Courses</option>
          <?php if ($courses) { $courses->data_seek(0); while($c=$courses->fetch_assoc()): ?>
            <option value="<?= $c['course_id'] ?>"
              <?= ($filter_course==$c['course_id']?'selected':'') ?>>
              <?= htmlspecialchars($c['course_name']) ?></option>
          <?php endwhile; } ?>
        </select>
      </div>
      <div class="col-md-2">
        <input type="date" name="filter_date" class="form-control form-control-sm"
               value="<?= htmlspecialchars($filter_date) ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filter</button>
        <a href="?action=list" class="btn btn-sm btn-outline-secondary">Clear</a>
      </div>
    </form>
  </div>
  <div class="card-body p-0">
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr><th>#</th><th>Student</th><th>Course</th><th>Date</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php $i=1; while($a=$attendances->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($a['student_name']) ?></td>
            <td><?= htmlspecialchars($a['course_name']) ?></td>
            <td><?= date('d M Y', strtotime($a['date'])) ?></td>
            <td>
              <?php if ($a['status'] === 'Present'): ?>
                <span class="badge badge-present">✓ Present</span>
              <?php else: ?>
                <span class="badge badge-absent">✗ Absent</span>
              <?php endif; ?>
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
             href="?action=list&search=<?= urlencode($search) ?>&filter_course=<?= $filter_course ?>&filter_date=<?= $filter_date ?>&page=<?= $p ?>">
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
function markAll(status) {
  document.querySelectorAll('.attend-radio').forEach(function(r) {
    if (r.value === status) r.checked = true;
  });
}
</script>
</body></html>
