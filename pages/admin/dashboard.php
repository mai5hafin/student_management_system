<?php
// ============================================================
//  pages/admin/dashboard.php — Admin Dashboard (FIXED)
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Admin Dashboard';
$activeMenu = 'dashboard';

// ── Safe query helpers ─────────────────────────────────────
function safeCount(mysqli $db, string $sql): int {
    $r = $db->query($sql);
    if (!$r) return 0;
    $row = $r->fetch_row();
    return (int)($row[0] ?? 0);
}
function safeVal(mysqli $db, string $sql): string {
    $r = $db->query($sql);
    if (!$r) return '0';
    $row = $r->fetch_row();
    return $row[0] ?? '0';
}

// ── Stats ──────────────────────────────────────────────────
$totalStudents = safeCount($conn, "SELECT COUNT(*) FROM Student");
$totalTeachers = safeCount($conn, "SELECT COUNT(*) FROM Teacher");
$totalCourses  = safeCount($conn, "SELECT COUNT(*) FROM Course");
$totalDepts    = safeCount($conn, "SELECT COUNT(*) FROM Department");
$pendingFees   = safeCount($conn, "SELECT COUNT(*) FROM Fee WHERE status='Pending'");
$totalFeeAmt   = safeVal($conn,   "SELECT COALESCE(SUM(amount),0) FROM Fee WHERE status='Paid'");
$feePaid       = safeCount($conn, "SELECT COUNT(*) FROM Fee WHERE status='Paid'");
$feePending    = $pendingFees;

// ── Recent Students ────────────────────────────────────────
$recentStudents = $conn->query(
    "SELECT s.student_id, s.name, s.email, s.photo, d.dept_name
     FROM Student s
     LEFT JOIN Department d ON s.dept_id = d.dept_id
     ORDER BY s.student_id DESC LIMIT 5"
);

// ── Recent Results ─────────────────────────────────────────
$recentResults = $conn->query(
    "SELECT s.name AS student_name, c.course_name, r.marks, r.grade
     FROM Result r
     JOIN Student s ON r.student_id = s.student_id
     JOIN Course  c ON r.course_id  = c.course_id
     ORDER BY r.result_id DESC LIMIT 5"
);

// ── Students per Department ────────────────────────────────
$deptStats = $conn->query(
    "SELECT d.dept_name, COUNT(s.student_id) AS total
     FROM Department d
     LEFT JOIN Student s ON d.dept_id = s.dept_id
     GROUP BY d.dept_id, d.dept_name
     ORDER BY total DESC"
);
$deptLabels = [];
$deptCounts = [];
if ($deptStats) {
    while ($row = $deptStats->fetch_assoc()) {
        $deptLabels[] = $row['dept_name'];
        $deptCounts[] = (int)$row['total'];
    }
}

// ── Monthly Fee Collection ─────────────────────────────────
$monthlyFees = $conn->query(
    "SELECT DATE_FORMAT(payment_date,'%b %Y') AS month,
            SUM(amount) AS total
     FROM Fee
     WHERE status='Paid'
       AND payment_date IS NOT NULL
       AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(payment_date,'%Y-%m')
     ORDER BY MIN(payment_date) ASC"
);
$feeMonths  = [];
$feeAmounts = [];
if ($monthlyFees) {
    while ($row = $monthlyFees->fetch_assoc()) {
        $feeMonths[]  = $row['month'];
        $feeAmounts[] = (float)$row['total'];
    }
}
if (empty($feeMonths)) { $feeMonths = ['No Data']; $feeAmounts = [0]; }

require_once ROOT . '/includes/layout.php';
?>

<!-- ── Stat Cards ─────────────────────────────────────── -->
<div class="row g-3 mb-4">
<?php
$stats = [
    ['Total Students', $totalStudents, 'bi-people-fill',            '#1a73e8','#e8f0fe'],
    ['Total Teachers', $totalTeachers, 'bi-person-badge-fill',      '#0f9d58','#e6f4ea'],
    ['Total Courses',  $totalCourses,  'bi-book-fill',              '#f4b400','#fef7e0'],
    ['Departments',    $totalDepts,    'bi-building-fill',          '#ab47bc','#f3e5f5'],
    ['Pending Fees',   $pendingFees,   'bi-exclamation-circle-fill','#e53935','#fce8e6'],
    ['Fees Collected', '৳'.number_format((float)$totalFeeAmt,2),
                                       'bi-cash-stack',             '#00897b','#e0f2f1'],
];
foreach ($stats as [$label,$value,$icon,$color,$bg]):
?>
<div class="col-xl-2 col-md-4 col-sm-6">
  <div class="stat-card h-100" style="background:<?= $bg ?>">
    <div class="stat-icon" style="background:<?= $color ?>">
      <i class="bi <?= $icon ?>"></i>
    </div>
    <div class="stat-info">
      <div class="value" style="color:<?= $color ?>"><?= $value ?></div>
      <div class="label"><?= $label ?></div>
    </div>
  </div>
</div>
<?php endforeach; ?>
</div>

<!-- ── Charts Row ─────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">
        <i class="bi bi-bar-chart-fill text-primary me-2"></i>Students per Department
      </div>
      <div class="card-body">
        <?php if (empty($deptLabels)): ?>
          <p class="text-muted text-center pt-4">No department data yet.</p>
        <?php else: ?>
          <canvas id="deptChart" height="110"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <i class="bi bi-pie-chart-fill text-success me-2"></i>Fee Payment Status
      </div>
      <div class="card-body d-flex align-items-center justify-content-center">
        <?php if ($feePaid + $feePending === 0): ?>
          <p class="text-muted">No fee data yet.</p>
        <?php else: ?>
          <canvas id="feeChart" height="180"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ── Monthly Fee Line ───────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <i class="bi bi-graph-up-arrow text-warning me-2"></i>Monthly Fee Collection (Last 6 Months)
      </div>
      <div class="card-body">
        <canvas id="feeLineChart" height="70"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- ── Recent Tables ─────────────────────────────────── -->
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people text-primary me-2"></i>Recently Added Students</span>
        <a href="<?= BASE_URL ?>pages/admin/students.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <div class="card-body p-0">
        <div class="table-wrapper">
          <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Photo</th><th>Name</th><th>Email</th><th>Department</th></tr></thead>
            <tbody>
            <?php if ($recentStudents && $recentStudents->num_rows > 0):
                  $i = 1; while ($s = $recentStudents->fetch_assoc()):
                  $src = ($s['photo'] && $s['photo'] !== 'default.png')
                       ? UPLOAD_URL . htmlspecialchars($s['photo'])
                       : BASE_URL . 'images/default.png'; ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><img src="<?= $src ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover"></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><small><?= htmlspecialchars($s['email']) ?></small></td>
                <td><span class="badge" style="background:#e8f0fe;color:#1a73e8"><?= htmlspecialchars($s['dept_name'] ?? '—') ?></span></td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="5" class="text-center text-muted py-3">No students yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-award text-warning me-2"></i>Recent Results</span>
        <a href="<?= BASE_URL ?>pages/admin/results.php" class="btn btn-sm btn-outline-warning">View All</a>
      </div>
      <div class="card-body p-0">
        <div class="table-wrapper">
          <table class="table table-hover mb-0">
            <thead><tr><th>Student</th><th>Course</th><th>Marks</th><th>Grade</th></tr></thead>
            <tbody>
            <?php if ($recentResults && $recentResults->num_rows > 0):
                  while ($r = $recentResults->fetch_assoc()):
                  $g = $r['grade'] ?? 'F';
                  $gClass = match($g) {
                    'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B',
                    'B-'=>'Bm','C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'
                  }; ?>
              <tr>
                <td><?= htmlspecialchars($r['student_name']) ?></td>
                <td><small><?= htmlspecialchars($r['course_name']) ?></small></td>
                <td><?= $r['marks'] ?></td>
                <td><span class="grade-badge grade-<?= $gClass ?>"><?= $g ?></span></td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="4" class="text-center text-muted py-3">No results yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php layoutClose(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?= BASE_URL ?>js/main.js"></script>
<script>
const COLORS = ['#1a73e8','#0f9d58','#f4b400','#ab47bc','#e53935','#00897b'];

<?php if (!empty($deptLabels)): ?>
new Chart(document.getElementById('deptChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($deptLabels) ?>,
    datasets: [{ label:'Students', data:<?= json_encode($deptCounts) ?>,
      backgroundColor:COLORS, borderRadius:6 }]
  },
  options: { plugins:{legend:{display:false}},
             scales:{y:{beginAtZero:true,ticks:{stepSize:1}}} }
});
<?php endif; ?>

<?php if ($feePaid + $feePending > 0): ?>
new Chart(document.getElementById('feeChart'), {
  type: 'doughnut',
  data: {
    labels: ['Paid','Pending'],
    datasets: [{ data:[<?= $feePaid ?>,<?= $feePending ?>],
      backgroundColor:['#0f9d58','#e53935'], borderWidth:0 }]
  },
  options: { cutout:'65%', plugins:{legend:{position:'bottom'}} }
});
<?php endif; ?>

new Chart(document.getElementById('feeLineChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($feeMonths) ?>,
    datasets: [{
      label: 'Amount Collected (৳)',
      data:  <?= json_encode($feeAmounts) ?>,
      borderColor:'#1a73e8', backgroundColor:'rgba(26,115,232,.1)',
      fill:true, tension:0.4, pointRadius:5, pointBackgroundColor:'#1a73e8'
    }]
  },
  options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});
</script>
</body>
</html>
