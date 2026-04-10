<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Teacher');

$pageTitle  = 'Mark Attendance';
$activeMenu = 'attendance';
$tid = (int)$_SESSION['teacher_id'];

$tr = $conn->prepare("SELECT dept_id FROM Teacher WHERE teacher_id=?");
$tr->bind_param('i',$tid); $tr->execute();
$teacher = $tr->get_result()->fetch_assoc(); $tr->close();
$dept_id = (int)($teacher['dept_id']??0);

$courses = $conn->query("SELECT course_id,course_name FROM Course WHERE dept_id=$dept_id ORDER BY course_name");

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk_attendance'])) {
    $course_id=(int)$_POST['course_id'];
    $date=clean($_POST['date']??'');
    foreach (($_POST['status']??[]) as $sid=>$status) {
        $sid=(int)$sid;
        $status=in_array($status,['Present','Absent'])?$status:'Absent';
        $chk=$conn->prepare("SELECT attendance_id FROM Attendance WHERE student_id=? AND course_id=? AND date=?");
        $chk->bind_param('iis',$sid,$course_id,$date); $chk->execute();
        $ex=$chk->get_result()->fetch_assoc(); $chk->close();
        if($ex){
            $u=$conn->prepare("UPDATE Attendance SET status=? WHERE student_id=? AND course_id=? AND date=?");
            $u->bind_param('siis',$status,$sid,$course_id,$date); $u->execute(); $u->close();
        } else {
            $ins=$conn->prepare("INSERT INTO Attendance (student_id,course_id,date,status) VALUES (?,?,?,?)");
            $ins->bind_param('iiss',$sid,$course_id,$date,$status); $ins->execute(); $ins->close();
        }
    }
    setFlash('success','Attendance saved.');
    redirect(BASE_URL.'pages/teacher/attendance.php?course_id='.$course_id.'&date='.$date);
}

$sel_course = (int)($_GET['course_id']??0);
$sel_date   = clean($_GET['date']??date('Y-m-d'));
$students   = null;
if ($sel_course) {
    $students = $conn->query(
        "SELECT s.student_id, s.name, COALESCE(a.status,'Absent') AS status
         FROM Enrollment e JOIN Student s ON e.student_id=s.student_id
         LEFT JOIN Attendance a ON a.student_id=s.student_id AND a.course_id=$sel_course AND a.date='$sel_date'
         WHERE e.course_id=$sel_course ORDER BY s.name"
    );
}

require_once ROOT . '/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-calendar-check me-2"></i>Mark Attendance</h4></div>

<div class="card mb-3"><div class="card-body">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label">Course</label>
      <select name="course_id" class="form-select" onchange="this.form.submit()">
        <option value="">-- Choose Course --</option>
        <?php if($courses) while($c=$courses->fetch_assoc()): ?>
          <option value="<?=$c['course_id']?>" <?=($sel_course==$c['course_id']?'selected':'')?>><?=htmlspecialchars($c['course_name'])?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Date</label>
      <input type="date" name="date" class="form-control" value="<?=htmlspecialchars($sel_date)?>" onchange="this.form.submit()">
    </div>
  </form>
</div></div>

<?php if ($sel_course && $students && $students->num_rows>0): ?>
<div class="card"><div class="card-body p-0">
<form method="POST">
  <input type="hidden" name="bulk_attendance" value="1">
  <input type="hidden" name="course_id" value="<?=$sel_course?>">
  <input type="hidden" name="date" value="<?=htmlspecialchars($sel_date)?>">
  <div class="p-3 border-bottom d-flex gap-2">
    <button type="button" class="btn btn-sm btn-success" onclick="markAll('Present')"><i class="bi bi-check-all me-1"></i>All Present</button>
    <button type="button" class="btn btn-sm btn-danger"  onclick="markAll('Absent')"><i class="bi bi-x-circle me-1"></i>All Absent</button>
  </div>
  <table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Student</th><th>Status</th></tr></thead>
    <tbody>
      <?php $i=1; while($s=$students->fetch_assoc()): ?>
      <tr>
        <td><?=$i++?></td>
        <td class="fw-semibold"><?=htmlspecialchars($s['name'])?></td>
        <td>
          <div class="d-flex gap-3">
            <div class="form-check">
              <input class="form-check-input attend-radio" type="radio" name="status[<?=$s['student_id']?>]" value="Present" <?=($s['status']==='Present'?'checked':'')?>>
              <label class="form-check-label text-success fw-semibold">✓ Present</label>
            </div>
            <div class="form-check">
              <input class="form-check-input attend-radio" type="radio" name="status[<?=$s['student_id']?>]" value="Absent" <?=($s['status']==='Absent'?'checked':'')?>>
              <label class="form-check-label text-danger fw-semibold">✗ Absent</label>
            </div>
          </div>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <div class="p-3"><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Attendance</button></div>
</form>
</div></div>
<?php elseif($sel_course): ?>
  <div class="alert alert-info">No students enrolled in this course.</div>
<?php endif; ?>

<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
<script>
function markAll(s){document.querySelectorAll('.attend-radio').forEach(r=>{if(r.value===s)r.checked=true;});}
</script>
</body></html>
