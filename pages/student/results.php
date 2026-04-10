<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');
$pageTitle='Results & GPA'; $activeMenu='results';
$sid=(int)$_SESSION['student_id'];

$results=$conn->query(
    "SELECT c.course_name, c.credit, r.marks, r.grade,
            CASE r.grade WHEN 'A+' THEN 4.00 WHEN 'A' THEN 3.75 WHEN 'A-' THEN 3.50
            WHEN 'B+' THEN 3.25 WHEN 'B' THEN 3.00 WHEN 'B-' THEN 2.75
            WHEN 'C+' THEN 2.50 WHEN 'C' THEN 2.25 WHEN 'D' THEN 2.00
            ELSE 0 END AS grade_point
     FROM Result r JOIN Course c ON r.course_id=c.course_id
     WHERE r.student_id=$sid ORDER BY c.course_name"
);

// GPA
$gpaR=$conn->query(
    "SELECT SUM(c.credit*CASE r.grade WHEN 'A+' THEN 4.00 WHEN 'A' THEN 3.75 WHEN 'A-' THEN 3.50
     WHEN 'B+' THEN 3.25 WHEN 'B' THEN 3.00 WHEN 'B-' THEN 2.75
     WHEN 'C+' THEN 2.50 WHEN 'C' THEN 2.25 WHEN 'D' THEN 2.00 ELSE 0 END)/SUM(c.credit) AS gpa,
     SUM(c.credit) AS total_credits
     FROM Result r JOIN Course c ON r.course_id=c.course_id
     WHERE r.student_id=$sid AND r.grade IS NOT NULL"
);
$gpaData=$gpaR?$gpaR->fetch_assoc():['gpa'=>0,'total_credits'=>0];
$gpa=round((float)($gpaData['gpa']??0),2);
$totalCredits=(int)($gpaData['total_credits']??0);

$gpaColor= $gpa>=3.5?'#0f9d58':($gpa>=3.0?'#1a73e8':($gpa>=2.5?'#f4b400':'#e53935'));

require_once ROOT.'/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-award me-2"></i>My Results & GPA</h4></div>

<!-- GPA Card -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-center" style="background:linear-gradient(135deg,<?=$gpaColor?>,<?=$gpaColor?>cc)">
      <div class="card-body py-4" style="color:#fff">
        <div style="font-size:3rem;font-weight:900"><?=number_format($gpa,2)?></div>
        <div class="fw-semibold">Cumulative GPA</div>
        <small class="opacity-75"><?=$totalCredits?> Total Credits Earned</small>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card h-100"><div class="card-body d-flex align-items-center">
      <div class="w-100">
        <h6 class="fw-bold mb-3">GPA Scale Reference</h6>
        <div class="row g-2 small">
          <?php $scale=[['A+','4.00','≥80'],['A','3.75','75–79'],['A-','3.50','70–74'],['B+','3.25','65–69'],['B','3.00','60–64'],['B-','2.75','55–59'],['C+','2.50','50–54'],['C','2.25','45–49'],['D','2.00','40–44'],['F','0.00','<40']];
          foreach($scale as [$g,$gp,$range]): $gc=match($g){'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm','C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'}; ?>
          <div class="col-6 col-md-4 col-lg-2 text-center">
            <span class="grade-badge grade-<?=$gc?>"><?=$g?></span>
            <div class="text-muted mt-1"><?=$gp?></div>
            <div class="text-muted" style="font-size:.7rem"><?=$range?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div></div>
  </div>
</div>

<!-- Results table -->
<div class="card"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead>
    <tr><th>#</th><th>Course</th><th>Credits</th><th>Marks</th><th>Grade</th><th>Grade Point</th></tr>
  </thead>
  <tbody>
    <?php $i=1; if($results&&$results->num_rows>0):
      while($r=$results->fetch_assoc()):
        $g=$r['grade']??'F';
        $gc=match($g){'A+'=>'Ap','A'=>'A','A-'=>'Am','B+'=>'Bp','B'=>'B','B-'=>'Bm','C+'=>'Cp','C'=>'C','D'=>'D',default=>'F'}; ?>
    <tr>
      <td><?=$i++?></td>
      <td class="fw-semibold"><?=htmlspecialchars($r['course_name'])?></td>
      <td><?=$r['credit']?></td>
      <td>
        <div class="d-flex align-items-center gap-2">
          <div class="progress flex-grow-1" style="height:6px;max-width:80px">
            <div class="progress-bar" style="width:<?=$r['marks']?>%;background:<?=$r['marks']>=60?'#0f9d58':'#e53935'?>"></div>
          </div>
          <?=$r['marks']?>
        </div>
      </td>
      <td><span class="grade-badge grade-<?=$gc?>"><?=$g?></span></td>
      <td><strong><?=number_format($r['grade_point'],2)?></strong></td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="6" class="text-center text-muted py-4">No results available yet.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div></div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
