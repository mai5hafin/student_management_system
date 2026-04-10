<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');
$pageTitle='My Attendance'; $activeMenu='attendance';
$sid=(int)$_SESSION['student_id'];

$attendance=$conn->query(
    "SELECT c.course_name,
            COUNT(a.attendance_id) AS total,
            SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present,
            ROUND(SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END)*100.0/NULLIF(COUNT(a.attendance_id),0),1) AS pct
     FROM Enrollment e
     JOIN Course c ON e.course_id=c.course_id
     LEFT JOIN Attendance a ON a.student_id=e.student_id AND a.course_id=e.course_id
     WHERE e.student_id=$sid
     GROUP BY c.course_id,c.course_name ORDER BY c.course_name"
);

$detail_course=(int)($_GET['course_id']??0);
$detailLog=null;
$detailName='';
if($detail_course){
    $cr=$conn->query("SELECT course_name FROM Course WHERE course_id=$detail_course");
    if($cr) $detailName=($cr->fetch_assoc())['course_name']??'';
    $detailLog=$conn->query(
        "SELECT date,status FROM Attendance
         WHERE student_id=$sid AND course_id=$detail_course ORDER BY date DESC"
    );
}

// Overall
$ovR=$conn->query("SELECT COUNT(*) AS t, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) AS p FROM Attendance WHERE student_id=$sid");
$ov=$ovR?$ovR->fetch_assoc():['t'=>0,'p'=>0];
$ovPct=$ov['t']>0?round($ov['p']/$ov['t']*100,1):0;

require_once ROOT.'/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-calendar-check me-2"></i>My Attendance</h4></div>

<!-- Overall -->
<div class="card mb-4">
  <div class="card-body">
    <div class="d-flex align-items-center gap-3">
    <div class="stat-icon" 
style="background:<?= $ovPct>=75 ? '#0f9d58' : '#e53935' ?>;
width:56px;
height:56px;
border-radius:12px;
display:flex;
align-items:center;
justify-content:center;
font-size:1.5rem;
color:#fff">
        <i class="bi bi-calendar-check-fill"></i>
      </div>
      <div>
        <div style="font-size:1.8rem;font-weight:800;color:<?=$ovPct>=75?'#0f9d58':'#e53935'?>"><?=$ovPct?>%</div>
        <div class="text-muted">Overall Attendance · <?=$ov['p']?> Present out of <?=$ov['t']?> classes</div>
        <?php if($ovPct<75): ?>
          <span class="badge bg-danger mt-1">⚠ Below 75% — At Risk</span>
        <?php else: ?>
          <span class="badge bg-success mt-1">✓ Good Standing</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Per course -->
<div class="card mb-4"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Course</th><th>Present</th><th>Total</th><th>Percentage</th><th>Status</th><th>Detail</th></tr></thead>
  <tbody>
    <?php $i=1; if($attendance) while($a=$attendance->fetch_assoc()):
      $pct=(float)($a['pct']??0);
      $color=$pct>=75?'#0f9d58':($pct>=50?'#f4b400':'#e53935'); ?>
    <tr>
      <td><?=$i++?></td>
      <td class="fw-semibold"><?=htmlspecialchars($a['course_name'])?></td>
      <td><?=$a['present']?></td>
      <td><?=$a['total']?></td>
      <td>
        <div class="d-flex align-items-center gap-2">
          <div class="progress flex-grow-1" style="height:8px;max-width:100px">
            <div class="progress-bar" style="width:<?=$pct?>%;background:<?=$color?>"></div>
          </div>
          <strong style="color:<?=$color?>"><?=$pct?>%</strong>
        </div>
      </td>
      <td>
        <?php if($pct>=75): ?>
          <span class="badge bg-success">Good</span>
        <?php elseif($pct>=50): ?>
          <span class="badge bg-warning text-dark">Warning</span>
        <?php else: ?>
          <span class="badge bg-danger">At Risk</span>
        <?php endif; ?>
      </td>
      <td>
        <?php
        // Find course_id for detail link
        $cid_r=$conn->query("SELECT course_id FROM Course WHERE course_name='".mysqli_real_escape_string($conn,$a['course_name'])."' LIMIT 1");
        $cid_row=$cid_r?$cid_r->fetch_assoc():null;
        $cid_val=$cid_row?$cid_row['course_id']:0;
        ?>
        <a href="?course_id=<?=$cid_val?>" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-eye"></i>
        </a>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
</div></div>

<!-- Detail log -->
<?php if($detailLog && $detailName): ?>
<div class="card">
  <div class="card-header fw-semibold">
    <i class="bi bi-list-check me-2"></i>Attendance Log — <?=htmlspecialchars($detailName)?>
    <a href="?" class="btn btn-sm btn-outline-secondary float-end">Close</a>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead><tr><th>#</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php $i=1; while($d=$detailLog->fetch_assoc()): ?>
        <tr>
          <td><?=$i++?></td>
          <td><?=date('d M Y',strtotime($d['date']))?></td>
          <td><?php if($d['status']==='Present'): ?>
            <span class="badge badge-present">✓ Present</span>
          <?php else: ?>
            <span class="badge badge-absent">✗ Absent</span>
          <?php endif; ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
