<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');
$pageTitle='My Courses'; $activeMenu='courses';
$sid=(int)$_SESSION['student_id'];
$enrollments=$conn->query("SELECT e.*,c.course_name,c.credit,d.dept_name FROM Enrollment e JOIN Course c ON e.course_id=c.course_id LEFT JOIN Department d ON c.dept_id=d.dept_id WHERE e.student_id=$sid ORDER BY e.year DESC,e.semester");
require_once ROOT.'/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-book me-2"></i>My Enrolled Courses</h4></div>
<div class="card"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Course Name</th><th>Credits</th><th>Department</th><th>Semester</th><th>Year</th></tr></thead>
  <tbody>
    <?php $i=1; if($enrollments) while($e=$enrollments->fetch_assoc()): ?>
    <tr>
      <td><?=$i++?></td>
      <td class="fw-semibold"><?=htmlspecialchars($e['course_name'])?></td>
      <td><span class="badge bg-secondary"><?=$e['credit']?> cr</span></td>
      <td><?=htmlspecialchars($e['dept_name']??'—')?></td>
      <td><span class="badge bg-info text-dark"><?=htmlspecialchars($e['semester'])?></span></td>
      <td><?=$e['year']?></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
</div></div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
