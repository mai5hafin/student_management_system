<?php
// ============================================================
//  pages/admin/reports.php — Reports (Print + PDF)
// ============================================================
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Admin');

$pageTitle  = 'Reports';
$activeMenu = 'reports';

$type       = clean($_GET['type']    ?? '');
$student_id = (int)($_GET['student_id'] ?? 0);
$course_id  = (int)($_GET['course_id']  ?? 0);
$dept_id    = (int)($_GET['dept_id']    ?? 0);
$semester   = clean($_GET['semester']   ?? '');
$year       = (int)($_GET['year']       ?? 0);

$students   = $conn->query("SELECT student_id,name FROM Student ORDER BY name");
$courses    = $conn->query("SELECT course_id,course_name FROM Course ORDER BY course_name");
$depts      = $conn->query("SELECT dept_id,dept_name FROM Department ORDER BY dept_name");

// ── Generate report data ───────────────────────────────────
$reportData = [];
$reportTitle = '';

if ($type === 'student' && $student_id) {
    $reportTitle = 'Student Report';
    $r = $conn->prepare(
        "SELECT s.*, d.dept_name FROM Student s
         LEFT JOIN Department d ON s.dept_id=d.dept_id
         WHERE s.student_id=?"
    );
    $r->bind_param('i',$student_id); $r->execute();
    $reportData['student'] = $r->get_result()->fetch_assoc(); $r->close();

    $reportData['enrollments'] = $conn->query(
        "SELECT e.*,c.course_name FROM Enrollment e
         JOIN Course c ON e.course_id=c.course_id WHERE e.student_id=$student_id"
    );
    $reportData['results'] = $conn->query(
        "SELECT r.*,c.course_name FROM Result r
         JOIN Course c ON r.course_id=c.course_id WHERE r.student_id=$student_id"
    );
    $reportData['fees'] = $conn->query(
        "SELECT * FROM Fee WHERE student_id=$student_id ORDER BY fee_id"
    );
    // GPA
    $gpaR = $conn->query(
        "SELECT ROUND(SUM(c.credit*CASE r.grade WHEN 'A+' THEN 4.00 WHEN 'A' THEN 3.75
         WHEN 'A-' THEN 3.50 WHEN 'B+' THEN 3.25 WHEN 'B' THEN 3.00 WHEN 'B-' THEN 2.75
         WHEN 'C+' THEN 2.50 WHEN 'C' THEN 2.25 WHEN 'D' THEN 2.00 ELSE 0 END)/SUM(c.credit),2) AS gpa
         FROM Result r JOIN Course c ON r.course_id=c.course_id WHERE r.student_id=$student_id"
    );
    $reportData['gpa'] = $gpaR ? (float)($gpaR->fetch_row()[0] ?? 0) : 0;
    // Attendance
    $attR = $conn->query(
        "SELECT COUNT(*) AS t, SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) AS p
         FROM Attendance WHERE student_id=$student_id"
    );
    $att = $attR ? $attR->fetch_assoc() : ['t'=>0,'p'=>0];
    $reportData['att_pct'] = $att['t']>0 ? round($att['p']/$att['t']*100,1) : 0;

} elseif ($type === 'result') {
    $reportTitle = 'Result Report';
    $where = "WHERE 1=1";
    if ($student_id) $where .= " AND r.student_id=$student_id";
    if ($course_id)  $where .= " AND r.course_id=$course_id";
    $reportData['results'] = $conn->query(
        "SELECT s.name AS student_name, c.course_name, r.marks, r.grade
         FROM Result r JOIN Student s ON r.student_id=s.student_id
         JOIN Course c ON r.course_id=c.course_id $where ORDER BY s.name"
    );

} elseif ($type === 'attendance') {
    $reportTitle = 'Attendance Report';
    $where = "WHERE 1=1";
    if ($student_id) $where .= " AND a.student_id=$student_id";
    if ($course_id)  $where .= " AND a.course_id=$course_id";
    $reportData['attendance'] = $conn->query(
        "SELECT s.name AS student_name, c.course_name,
                COUNT(a.attendance_id) AS total,
                SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present,
                ROUND(SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END)*100.0/NULLIF(COUNT(a.attendance_id),0),1) AS pct
         FROM Attendance a JOIN Student s ON a.student_id=s.student_id
         JOIN Course c ON a.course_id=c.course_id $where
         GROUP BY a.student_id,a.course_id ORDER BY s.name"
    );

} elseif ($type === 'fee') {
    $reportTitle = 'Fee Report';
    $where = "WHERE 1=1";
    if ($student_id) $where .= " AND f.student_id=$student_id";
    $status = clean($_GET['fee_status']??'');
    if ($status) $where .= " AND f.status='$status'";
    $reportData['fees'] = $conn->query(
        "SELECT s.name AS student_name, f.amount, f.payment_date, f.status
         FROM Fee f JOIN Student s ON f.student_id=s.student_id
         $where ORDER BY s.name"
    );

} elseif ($type === 'course') {
    $reportTitle = 'Course Report';
    $where = $dept_id ? "WHERE c.dept_id=$dept_id" : '';
    $reportData['courses'] = $conn->query(
        "SELECT c.course_name, c.credit, d.dept_name,
                COUNT(DISTINCT e.student_id) AS enrolled,
                ROUND(AVG(r.marks),2) AS avg_marks
         FROM Course c LEFT JOIN Department d ON c.dept_id=d.dept_id
         LEFT JOIN Enrollment e ON e.course_id=c.course_id
         LEFT JOIN Result r ON r.course_id=c.course_id
         $where GROUP BY c.course_id ORDER BY c.course_name"
    );
}

$isPrint = isset($_GET['print']);
if ($isPrint) {
    // ── Print/PDF view ─────────────────────────────────────
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?=$reportTitle?> — SMS</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<style>
  body{font-family:'Segoe UI',sans-serif;background:#fff;padding:20px}
  .report-header{text-align:center;border-bottom:2px solid #1a73e8;padding-bottom:12px;margin-bottom:20px}
  .report-header h3{color:#1a73e8;margin:0}
  .report-header p{margin:0;color:#666}
  table{width:100%;border-collapse:collapse;font-size:.9rem}
  th,td{border:1px solid #dee2e6;padding:8px 10px;text-align:left}
  th{background:#f0f4ff;color:#1a73e8;font-weight:600}
  .badge-paid{background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:4px;font-size:.8rem}
  .badge-pending{background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:4px;font-size:.8rem}
  .section-title{font-weight:700;color:#1a73e8;margin:16px 0 6px;font-size:1rem}
  .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px}
  .info-item{background:#f8f9fa;padding:8px 12px;border-radius:6px}
  .info-label{font-size:.75rem;color:#666;display:block}
  .info-value{font-weight:600}
  @media print{.no-print{display:none!important}body{padding:0}}
</style>
</head>
<body>

<div class="no-print mb-3 d-flex gap-2">
  <button onclick="window.print()" class="btn btn-primary btn-sm">
    <i class="bi bi-printer me-1"></i>Print</button>
  <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Close</button>
</div>

<div class="report-header">
  <h3>Student Management System</h3>
  <p><?=$reportTitle?> &nbsp;·&nbsp; Generated: <?=date('d M Y, h:i A')?></p>
</div>

<?php
// ── Student Report ─────────────────────────────────────────
if ($type==='student' && isset($reportData['student'])):
  $s=$reportData['student'];
  $photoSrc=(!empty($s['photo'])&&$s['photo']!=='default.png')
            ?UPLOAD_URL.htmlspecialchars($s['photo'])
            :BASE_URL.'images/default.png';
?>
<div style="display:flex;align-items:center;gap:16px;margin-bottom:16px">
  <img src="<?=$photoSrc?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid #1a73e8" onerror="this.style.display='none'">
  <div>
    <h4 style="margin:0"><?=htmlspecialchars($s['name'])?></h4>
    <p style="margin:0;color:#666"><?=htmlspecialchars($s['dept_name']??'—')?></p>
  </div>
</div>
<div class="info-grid">
  <div class="info-item"><span class="info-label">Email</span><span class="info-value"><?=htmlspecialchars($s['email'])?></span></div>
  <div class="info-item"><span class="info-label">Phone</span><span class="info-value"><?=htmlspecialchars($s['phone']??'—')?></span></div>
  <div class="info-item"><span class="info-label">Gender</span><span class="info-value"><?=htmlspecialchars($s['gender']??'—')?></span></div>
  <div class="info-item"><span class="info-label">Date of Birth</span><span class="info-value"><?=$s['date_of_birth']??'—'?></span></div>
  <div class="info-item"><span class="info-label">GPA</span><span class="info-value" style="color:#1a73e8;font-size:1.1rem"><?=number_format($reportData['gpa'],2)?></span></div>
  <div class="info-item"><span class="info-label">Attendance</span><span class="info-value" style="color:<?=$reportData['att_pct']>=75?'#0f9d58':'#e53935'?>"><?=$reportData['att_pct']?>%</span></div>
</div>

<p class="section-title">Academic Results</p>
<table>
  <thead><tr><th>#</th><th>Course</th><th>Marks</th><th>Grade</th></tr></thead>
  <tbody>
    <?php $i=1; if($reportData['results']) while($r=$reportData['results']->fetch_assoc()): ?>
    <tr><td><?=$i++?></td><td><?=htmlspecialchars($r['course_name'])?></td><td><?=$r['marks']?></td><td><strong><?=$r['grade']?></strong></td></tr>
    <?php endwhile; ?>
  </tbody>
</table>

<p class="section-title">Fee Records</p>
<table>
  <thead><tr><th>#</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
  <tbody>
    <?php $i=1; if($reportData['fees']) while($f=$reportData['fees']->fetch_assoc()): ?>
    <tr>
      <td><?=$i++?></td>
      <td>৳<?=number_format($f['amount'],2)?></td>
      <td><?=$f['payment_date']??'—'?></td>
      <td><span class="badge-<?=strtolower($f['status'])?>"><?=$f['status']?></span></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php elseif ($type==='result' && isset($reportData['results'])): ?>
<table>
  <thead><tr><th>#</th><th>Student</th><th>Course</th><th>Marks</th><th>Grade</th></tr></thead>
  <tbody>
    <?php $i=1; while($r=$reportData['results']->fetch_assoc()): ?>
    <tr><td><?=$i++?></td><td><?=htmlspecialchars($r['student_name'])?></td><td><?=htmlspecialchars($r['course_name'])?></td><td><?=$r['marks']?></td><td><strong><?=$r['grade']?></strong></td></tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php elseif ($type==='attendance' && isset($reportData['attendance'])): ?>
<table>
  <thead><tr><th>#</th><th>Student</th><th>Course</th><th>Present</th><th>Total</th><th>Percentage</th></tr></thead>
  <tbody>
    <?php $i=1; while($a=$reportData['attendance']->fetch_assoc()): ?>
    <tr>
      <td><?=$i++?></td>
      <td><?=htmlspecialchars($a['student_name'])?></td>
      <td><?=htmlspecialchars($a['course_name'])?></td>
      <td><?=$a['present']?></td>
      <td><?=$a['total']?></td>
      <td style="color:<?=$a['pct']>=75?'#0f9d58':'#e53935?>'><strong><?=$a['pct']?>%</strong></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<?php elseif ($type==='fee' && isset($reportData['fees'])): ?>
<table>
  <thead><tr><th>#</th><th>Student</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
  <tbody>
    <?php $i=1; $total=0; while($f=$reportData['fees']->fetch_assoc()): $total+=$f['amount']; ?>
    <tr>
      <td><?=$i++?></td>
      <td><?=htmlspecialchars($f['student_name'])?></td>
      <td>৳<?=number_format($f['amount'],2)?></td>
      <td><?=$f['payment_date']??'—'?></td>
      <td><span class="badge-<?=strtolower($f['status'])?>"><?=$f['status']?></span></td>
    </tr>
    <?php endwhile; ?>
    <tr style="background:#f0f4ff"><td colspan="2"><strong>Total</strong></td><td><strong>৳<?=number_format($total,2)?></strong></td><td colspan="2"></td></tr>
  </tbody>
</table>

<?php elseif ($type==='course' && isset($reportData['courses'])): ?>
<table>
  <thead><tr><th>#</th><th>Course Name</th><th>Credits</th><th>Department</th><th>Enrolled</th><th>Avg Marks</th></tr></thead>
  <tbody>
    <?php $i=1; while($c=$reportData['courses']->fetch_assoc()): ?>
    <tr><td><?=$i++?></td><td><?=htmlspecialchars($c['course_name'])?></td><td><?=$c['credit']?></td><td><?=htmlspecialchars($c['dept_name']??'—')?></td><td><?=$c['enrolled']?></td><td><?=$c['avg_marks']??'—'?></td></tr>
    <?php endwhile; ?>
  </tbody>
</table>
<?php endif; ?>

<p style="margin-top:40px;color:#999;font-size:.8rem;text-align:center">
  Printed from Student Management System · <?=date('d M Y')?>
</p>
<script>window.onload=function(){window.print();}</script>
</body></html>
    <?php
    exit;
}

// ── Normal admin report page ───────────────────────────────
require_once ROOT . '/includes/layout.php';
?>

<div class="page-header">
  <h4><i class="bi bi-file-earmark-bar-graph me-2"></i>Reports</h4>
</div>

<div class="row g-3">
  <!-- Report selector cards -->
  <?php $reportTypes=[
    ['student',   'Student Report',    'bi-person-lines-fill', '#1a73e8','#e8f0fe','Full profile, results, fees, attendance for one student'],
    ['result',    'Result Report',     'bi-award-fill',        '#f4b400','#fef7e0','All results filtered by student or course'],
    ['attendance','Attendance Report', 'bi-calendar-check-fill','#0f9d58','#e6f4ea','Attendance percentages per student per course'],
    ['fee',       'Fee Report',        'bi-cash-stack',        '#00897b','#e0f2f1','Fee payment status — all or filtered'],
    ['course',    'Course Report',     'bi-book-fill',         '#ab47bc','#f3e5f5','Enrollment and average marks per course'],
  ];
  foreach ($reportTypes as [$t,$title,$icon,$color,$bg,$desc]): ?>
  <div class="col-md-4">
    <div class="card cursor-pointer border-2 <?=$type===$t?'border-primary':''?>"
         onclick="document.getElementById('typeInput').value='<?=$t?>';document.getElementById('filterForm').submit()"
         style="cursor:pointer;<?=$type===$t?"border-color:$color!important":''?>">
      <div class="card-body d-flex align-items-center gap-3 py-3">
        <div class="stat-icon" style="background:<?=$color?>;width:48px;height:48px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
          <i class="bi <?=$icon?>" style="color:#fff;font-size:1.3rem"></i>
        </div>
        <div>
          <div class="fw-semibold"><?=$title?></div>
          <small class="text-muted"><?=$desc?></small>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if ($type): ?>
<div class="card mt-4">
  <div class="card-header fw-semibold">
    <i class="bi bi-funnel me-2"></i>Filter — <?=ucfirst($type)?> Report
  </div>
  <div class="card-body">
    <form method="GET" id="filterForm" target="_blank" action="">
      <input type="hidden" name="type" id="typeInput" value="<?=$type?>">
      <input type="hidden" name="print" value="1">
      <div class="row g-3 align-items-end">

        <?php if(in_array($type,['student','result','attendance','fee'])): ?>
        <div class="col-md-4">
          <label class="form-label">Student <?=$type==='student'?'*':''?></label>
          <select name="student_id" class="form-select" <?=$type==='student'?'required':''?>>
            <option value="">All Students</option>
            <?php if($students) { $students->data_seek(0); while($s=$students->fetch_assoc()): ?>
              <option value="<?=$s['student_id']?>" <?=($student_id==$s['student_id']?'selected':'')?>>
                <?=htmlspecialchars($s['name'])?></option>
            <?php endwhile; } ?>
          </select>
        </div>
        <?php endif; ?>

        <?php if(in_array($type,['result','attendance'])): ?>
        <div class="col-md-4">
          <label class="form-label">Course</label>
          <select name="course_id" class="form-select">
            <option value="">All Courses</option>
            <?php if($courses) { $courses->data_seek(0); while($c=$courses->fetch_assoc()): ?>
              <option value="<?=$c['course_id']?>" <?=($course_id==$c['course_id']?'selected':'')?>>
                <?=htmlspecialchars($c['course_name'])?></option>
            <?php endwhile; } ?>
          </select>
        </div>
        <?php endif; ?>

        <?php if($type==='fee'): ?>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="fee_status" class="form-select">
            <option value="">All</option>
            <option value="Paid">Paid</option>
            <option value="Pending">Pending</option>
          </select>
        </div>
        <?php endif; ?>

        <?php if($type==='course'): ?>
        <div class="col-md-4">
          <label class="form-label">Department</label>
          <select name="dept_id" class="form-select">
            <option value="">All Departments</option>
            <?php if($depts) { $depts->data_seek(0); while($d=$depts->fetch_assoc()): ?>
              <option value="<?=$d['dept_id']?>" <?=($dept_id==$d['dept_id']?'selected':'')?>>
                <?=htmlspecialchars($d['dept_name'])?></option>
            <?php endwhile; } ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="col-md-4">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-printer me-1"></i>Generate & Print / Export PDF
          </button>
        </div>
      </div>
    </form>
    <p class="text-muted small mt-2 mb-0">
      <i class="bi bi-info-circle me-1"></i>Report opens in a new tab. Use your browser's Print → Save as PDF to export.
    </p>
  </div>
</div>
<?php endif; ?>

<form id="filterForm" style="display:none"></form>
<script>
// Allow card clicks to change type without print
document.querySelectorAll('[onclick]').forEach(el=>{
  el.addEventListener('click',function(e){
    const t=this.getAttribute('onclick').match(/'([^']+)'/)[1];
    const url=new URL(window.location);
    url.searchParams.set('type',t);
    url.searchParams.delete('print');
    window.location=url.toString();
    e.stopImmediatePropagation();
  });
});
</script>

<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
