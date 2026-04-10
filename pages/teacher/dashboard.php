<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Teacher');

$pageTitle  = 'Teacher Dashboard';
$activeMenu = 'dashboard';
$tid = (int)$_SESSION['teacher_id'];

// Teacher info
$tr = $conn->prepare("SELECT t.*, d.dept_name FROM Teacher t LEFT JOIN Department d ON t.dept_id=d.dept_id WHERE t.teacher_id=?");
$tr->bind_param('i',$tid); $tr->execute();
$teacher = $tr->get_result()->fetch_assoc(); $tr->close();

// Courses in teacher's department
$courses = $conn->query("SELECT c.*, COUNT(e.enrollment_id) AS enrolled
    FROM Course c LEFT JOIN Enrollment e ON c.course_id=e.course_id
    WHERE c.dept_id=".($teacher['dept_id']??0)."
    GROUP BY c.course_id");

$totalStudents = $conn->query("SELECT COUNT(*) FROM Student WHERE dept_id=".($teacher['dept_id']??0))->fetch_row()[0];
$totalCourses  = $conn->query("SELECT COUNT(*) FROM Course  WHERE dept_id=".($teacher['dept_id']??0))->fetch_row()[0];
$pendingResults= $conn->query("SELECT COUNT(DISTINCT e.student_id) FROM Enrollment e
    JOIN Course c ON e.course_id=c.course_id
    LEFT JOIN Result r ON r.student_id=e.student_id AND r.course_id=e.course_id
    WHERE c.dept_id=".($teacher['dept_id']??0)." AND r.result_id IS NULL")->fetch_row()[0];

require_once ROOT . '/includes/layout.php';
?>
<div class="row g-3 mb-4">
  <?php $stats=[
    ['My Department',$teacher['dept_name']??'—','bi-building-fill','#ab47bc','#f3e5f5'],
    ['Dept Students',$totalStudents,'bi-people-fill','#1a73e8','#e8f0fe'],
    ['Dept Courses', $totalCourses, 'bi-book-fill','#0f9d58','#e6f4ea'],
    ['Pending Results',$pendingResults,'bi-exclamation-circle','#e53935','#fce8e6'],
  ];
  foreach($stats as [$l,$v,$i,$c,$b]): ?>
  <div class="col-md-3">
    <div class="stat-card" style="background:<?=$b?>">
      <div class="stat-icon" style="background:<?=$c?>"><i class="bi <?=$i?>"></i></div>
      <div class="stat-info">
        <div class="value" style="color:<?=$c?>;font-size:1.4rem"><?=$v?></div>
        <div class="label"><?=$l?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header fw-semibold"><i class="bi bi-book text-success me-2"></i>Courses in My Department</div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead><tr><th>#</th><th>Course Name</th><th>Credits</th><th>Enrolled</th><th>Actions</th></tr></thead>
      <tbody>
        <?php $i=1; if($courses) while($c=$courses->fetch_assoc()): ?>
        <tr>
          <td><?=$i++?></td>
          <td class="fw-semibold"><?=htmlspecialchars($c['course_name'])?></td>
          <td><span class="badge bg-secondary"><?=$c['credit']?> cr</span></td>
          <td><span class="badge bg-primary"><?=$c['enrolled']?></span></td>
          <td>
            <a href="<?=BASE_URL?>pages/teacher/marks.php?course_id=<?=$c['course_id']?>" class="btn btn-sm btn-outline-warning me-1"><i class="bi bi-pencil-square"></i> Marks</a>
            <a href="<?=BASE_URL?>pages/teacher/attendance.php?course_id=<?=$c['course_id']?>" class="btn btn-sm btn-outline-success"><i class="bi bi-calendar-check"></i> Attendance</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
