<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Teacher');

$pageTitle  = 'My Students';
$activeMenu = 'students';
$tid = (int)$_SESSION['teacher_id'];

$tr = $conn->prepare("SELECT dept_id FROM Teacher WHERE teacher_id=?");
$tr->bind_param('i',$tid); $tr->execute();
$teacher = $tr->get_result()->fetch_assoc(); $tr->close();
$dept_id = (int)($teacher['dept_id']??0);

$search = clean($_GET['search']??'');
$where  = "WHERE s.dept_id=$dept_id".($search?" AND s.name LIKE '%$search%'":'');
$baseSql= "SELECT s.*, d.dept_name FROM Student s LEFT JOIN Department d ON s.dept_id=d.dept_id $where ORDER BY s.name";
[$students,$totalPages,$curPage] = paginate($conn,$baseSql,15);

require_once ROOT . '/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-people me-2"></i>My Department Students</h4></div>
<div class="card">
  <div class="card-header">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name…" value="<?=htmlspecialchars($search)?>" style="max-width:260px">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
      <?php if($search): ?><a href="?" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead><tr><th>#</th><th>Photo</th><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
      <tbody>
        <?php $i=1; while($s=$students->fetch_assoc()): ?>
        <tr>
          <td><?=$i++?></td>
          <td>
            <?php $src=(!empty($s['photo'])&&$s['photo']!=='default.png')?UPLOAD_URL.htmlspecialchars($s['photo']):BASE_URL.'images/default.png'; ?>
            <img src="<?=$src?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src='<?=BASE_URL?>images/default.png'">
          </td>
          <td class="fw-semibold"><?=htmlspecialchars($s['name'])?></td>
          <td><?=htmlspecialchars($s['email'])?></td>
          <td><?=htmlspecialchars($s['phone']??'—')?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php if($totalPages>1): ?>
    <div class="d-flex justify-content-center py-3">
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for($p=1;$p<=$totalPages;$p++): ?>
        <li class="page-item <?=$p==$curPage?'active':''?>"><a class="page-link" href="?search=<?=urlencode($search)?>&page=<?=$p?>"><?=$p?></a></li>
        <?php endfor; ?>
      </ul></nav>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
