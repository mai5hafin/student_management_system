<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');

$pageTitle  = 'Student Dashboard';
$activeMenu = 'dashboard';
$sid = (int)$_SESSION['student_id'];

// Student info
$sr = $conn->prepare("SELECT s.*, d.dept_name FROM Student s LEFT JOIN Department d ON s.dept_id=d.dept_id WHERE s.student_id=?");
$sr->bind_param('i',$sid); $sr->execute();
$student = $sr->get_result()->fetch_assoc(); $sr->close();

// Stats
$enrolledCourses = (int)$conn->query("SELECT COUNT(*) FROM Enrollment WHERE student_id=$sid")->fetch_row()[0];
$resultsCount    = (int)$conn->query("SELECT COUNT(*) FROM Result WHERE student_id=$sid")->fetch_row()[0];
$feePaid         = (int)$conn->query("SELECT COUNT(*) FROM Fee WHERE student_id=$sid AND status='Paid'")->fetch_row()[0];
$feePending      = (int)$conn->query("SELECT COUNT(*) FROM Fee WHERE student_id=$sid AND status='Pending'")->fetch_row()[0];

// Attendance overall
$attR = $conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) AS present FROM Attendance WHERE student_id=$sid");
$att  = $attR ? $attR->fetch_assoc() : ['total'=>0,'present'=>0];
$attPct = $att['total'] > 0 ? round($att['present']/$att['total']*100,1) : 0;

// GPA calculation
$gpaR = $conn->query(
    "SELECT SUM(c.credit * CASE r.grade
        WHEN 'A+' THEN 4.00 WHEN 'A' THEN 3.75 WHEN 'A-' THEN 3.50
        WHEN 'B+' THEN 3.25 WHEN 'B' THEN 3.00 WHEN 'B-' THEN 2.75
        WHEN 'C+' THEN 2.50 WHEN 'C' THEN 2.25 WHEN 'D'  THEN 2.00
        ELSE 0 END) / SUM(c.credit) AS gpa
     FROM Result r JOIN Course c ON r.course_id=c.course_id
     WHERE r.student_id=$sid AND r.grade IS NOT NULL"
);
$gpa = $gpaR ? round((float)($gpaR->fetch_assoc()['gpa']??0),2) : 0;

// Recent results
$recentRes = $conn->query(
    "SELECT c.course_name, r.marks, r.grade FROM Result r
     JOIN Course c ON r.course_id=c.course_id
     WHERE r.student_id=$sid ORDER BY r.result_id DESC LIMIT 5"
);

require_once ROOT . '/includes/layout.php';
?>
<!-- Welcome banner -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1a73e8,#0d47a1);color:#fff;border:none">
  <div class="card-body d-flex align-items-center gap-3 p-3">
    <?php $photoSrc=(!empty($student['photo'])&&$student['photo']!=='default.png')?UPLOAD_URL.htmlspecialchars($student['photo']):BASE_URL.'images/default.png'; ?>
    <img src="<?=$photoSrc?>" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.5)" onerror="this.src='<?=BASE_URL?>images/default.png'">
    <div>
      <h5 class="mb-0 fw-bold">Welcome, <?=htmlspecialchars($student['name'])?>!</h5>
      <small class="opacity-75"><?=htmlspecialchars($student['dept_name']??'—')?> · <?=htmlspecialchars($student['email']??'')?></small>
    </div>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <?php $stats=[
    ['Enrolled Courses',$enrolledCourses,'bi-book-fill','#1a73e8','#e8f0fe'],
    ['Results',         $resultsCount,  'bi-award-fill','#f4b400','#fef7e0'],
    ['Attendance',      $attPct.'%',    'bi-calendar-check-fill','#0f9d58','#e6f4ea'],
    ['GPA',             number_format($gpa,2),'bi-mortarboard-fill','#ab47bc','#f3e5f5'],
    ['Fees Paid',       $feePaid,       'bi-check-circle-fill','#00897b','#e0f2f1'],
    ['Fees Pending',    $feePending,    'bi-exclamation-circle-fill','#e53935','#fce8e6'],
  ];
  foreach($stats as [$l,$v,$ic,$c,$b]): ?>
  <div class="col-xl-2 col-md-4 col-sm-6">
    <div class="stat-card" style="background:<?=$b?>">
      <div class="stat-icon" style="background:<?=$c?>"><i class="bi <?=$ic?>"></i></div>
      <div class="stat-info">
        <div class="value" style="color:<?=$c?>"><?=$v?></div>
        <div class="label"><?=$l?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <!-- Attendance bar -->
  <div class="col-md-5">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-pie-chart me-2 text-success"></i>Attendance Overview</div>
      <div class="card-body text-center">
        <div style="position:relative;display:inline-block">
          <canvas id="attChart" width="180" height="180"></canvas>
          <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:1.5rem;font-weight:700;color:#1a73e8"><?=$attPct?>%</div>
        </div>
        <p class="mt-2 mb-0 text-muted"><?=$att['present']?> Present / <?=$att['total']?> Total Classes</p>
      </div>
    </div>
  </div>

  <!-- Recent results -->
  <div class="col-md-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-award text-warning me-2"></i>Recent Results</span>
        <a href="<?=BASE_URL?>pages/student/results.php" class="btn btn-sm btn-outline-warning">View All</a>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover mb-0">
          <thead><tr><th>Course</th><th>Marks</th><th>Grade</th></tr></thead>
          <tbody>
            <?php if($recentRes&&$recentRes->num_rows>0):
              while($r=$recentRes->fetch_assoc()):
                $g=$r['grade']??'F';
                $gc=match($g){'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm','C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'}; ?>
            <tr>
              <td><?=htmlspecialchars($r['course_name'])?></td>
              <td><?=$r['marks']?></td>
              <td><span class="grade-badge grade-<?=$gc?>"><?=$g?></span></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="3" class="text-muted text-center py-3">No results yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php layoutClose(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="<?=BASE_URL?>js/main.js"></script>
<script>
new Chart(document.getElementById('attChart'),{
  type:'doughnut',
  data:{
    labels:['Present','Absent'],
    datasets:[{data:[<?=$att['present']?>,<?=max(0,$att['total']-$att['present'])?>],backgroundColor:['#0f9d58','#e0e0e0'],borderWidth:0}]
  },
  options:{cutout:'70%',plugins:{legend:{display:false}}}
});
</script>
</body></html>
