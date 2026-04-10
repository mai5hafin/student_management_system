<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Teacher');

$pageTitle  = 'Enter Marks';
$activeMenu = 'marks';
$tid = (int)$_SESSION['teacher_id'];

$tr = $conn->prepare("SELECT dept_id FROM Teacher WHERE teacher_id=?");
$tr->bind_param('i',$tid); $tr->execute();
$teacher = $tr->get_result()->fetch_assoc(); $tr->close();
$dept_id = (int)($teacher['dept_id'] ?? 0);

$courses = $conn->query("SELECT course_id, course_name FROM Course WHERE dept_id=$dept_id ORDER BY course_name");

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk_save'])) {
    foreach (($_POST['marks']??[]) as $result_id => $marks) {
        $marks = max(0, min(100, (float)$marks));
        $s = $conn->prepare("UPDATE Result SET marks=? WHERE result_id=?");
        $s->bind_param('di',$marks,(int)$result_id); $s->execute(); $s->close();
    }
    // Insert new results
    foreach (($_POST['new_marks']??[]) as $student_id => $marks) {
        $marks     = max(0, min(100, (float)$marks));
        $course_id = (int)($_POST['course_id'] ?? 0);
        $student_id= (int)$student_id;
        if ($marks > 0) {
            $chk=$conn->prepare("SELECT result_id FROM Result WHERE student_id=? AND course_id=?");
            $chk->bind_param('ii',$student_id,$course_id); $chk->execute();
            if ($chk->get_result()->num_rows===0) {
                $ins=$conn->prepare("INSERT INTO Result (student_id,course_id,marks) VALUES (?,?,?)");
                $ins->bind_param('iid',$student_id,$course_id,$marks); $ins->execute(); $ins->close();
            }
            $chk->close();
        }
    }
    setFlash('success','Marks saved successfully.');
    redirect(BASE_URL.'pages/teacher/marks.php?course_id='.(int)$_POST['course_id']);
}

$sel_course = (int)($_GET['course_id'] ?? 0);
$students   = null;
if ($sel_course) {
    $students = $conn->query(
        "SELECT s.student_id, s.name, r.result_id, COALESCE(r.marks,0) AS marks, r.grade
         FROM Enrollment e
         JOIN Student s ON e.student_id=s.student_id
         LEFT JOIN Result r ON r.student_id=s.student_id AND r.course_id=$sel_course
         WHERE e.course_id=$sel_course ORDER BY s.name"
    );
}

require_once ROOT . '/includes/layout.php';
?>
<div class="page-header">
  <h4><i class="bi bi-pencil-square me-2"></i>Enter Marks</h4>
</div>

<div class="card mb-3"><div class="card-body">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label">Select Course</label>
      <select name="course_id" class="form-select" onchange="this.form.submit()">
        <option value="">-- Choose Course --</option>
        <?php if($courses) while($c=$courses->fetch_assoc()): ?>
          <option value="<?=$c['course_id']?>" <?=($sel_course==$c['course_id']?'selected':'')?>><?=htmlspecialchars($c['course_name'])?></option>
        <?php endwhile; ?>
      </select>
    </div>
  </form>
</div></div>

<?php if ($sel_course && $students && $students->num_rows > 0): ?>
<div class="card"><div class="card-body p-0">
<form method="POST">
  <input type="hidden" name="bulk_save" value="1">
  <input type="hidden" name="course_id" value="<?=$sel_course?>">
  <div class="p-3 border-bottom">
    <span class="text-muted small">Tip: Grade auto-calculates when you type marks.</span>
  </div>
  <table class="table table-hover mb-0">
    <thead><tr><th>#</th><th>Student</th><th>Marks (0–100)</th><th>Grade Preview</th></tr></thead>
    <tbody>
      <?php $i=1; while($s=$students->fetch_assoc()):
        $rid=$s['result_id']; ?>
      <tr>
        <td><?=$i++?></td>
        <td class="fw-semibold"><?=htmlspecialchars($s['name'])?></td>
        <td style="width:180px">
          <?php if($rid): ?>
            <input type="number" name="marks[<?=$rid?>]" class="form-control form-control-sm marks-input"
                   data-id="<?=$rid?>" value="<?=$s['marks']?>" min="0" max="100" step="0.01">
          <?php else: ?>
            <input type="number" name="new_marks[<?=$s['student_id']?>]" class="form-control form-control-sm marks-input"
                   data-id="new_<?=$s['student_id']?>" value="0" min="0" max="100" step="0.01">
          <?php endif; ?>
        </td>
        <td>
          <?php $g=$s['grade']??'F';
          $gc=match($g){'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm','C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'}; ?>
          <span class="grade-badge grade-<?=$gc?>" id="gradePreview_<?=$rid?$rid:'new_'.$s['student_id']?>"><?=$g?></span>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <div class="p-3">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save All Marks</button>
  </div>
</form>
</div></div>
<?php elseif($sel_course): ?>
  <div class="alert alert-info">No students enrolled in this course.</div>
<?php endif; ?>

<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
