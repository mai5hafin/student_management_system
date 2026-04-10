<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');
$pageTitle='Fee Status'; $activeMenu='fees';
$sid=(int)$_SESSION['student_id'];

$fees=$conn->query("SELECT * FROM Fee WHERE student_id=$sid ORDER BY fee_id DESC");
$totalPaid=(float)$conn->query("SELECT COALESCE(SUM(amount),0) FROM Fee WHERE student_id=$sid AND status='Paid'")->fetch_row()[0];
$totalPending=(float)$conn->query("SELECT COALESCE(SUM(amount),0) FROM Fee WHERE student_id=$sid AND status='Pending'")->fetch_row()[0];

require_once ROOT.'/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-cash-coin me-2"></i>My Fee Status</h4></div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card" style="background:#e6f4ea">
      <div class="stat-icon" style="background:#0f9d58"><i class="bi bi-check-circle-fill"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#0f9d58;font-size:1.4rem">৳<?=number_format($totalPaid,2)?></div>
        <div class="label">Total Paid</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card" style="background:#fce8e6">
      <div class="stat-icon" style="background:#e53935"><i class="bi bi-clock-fill"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#e53935;font-size:1.4rem">৳<?=number_format($totalPending,2)?></div>
        <div class="label">Total Pending</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card" style="background:#e8f0fe">
      <div class="stat-icon" style="background:#1a73e8"><i class="bi bi-wallet2"></i></div>
      <div class="stat-info">
        <div class="value" style="color:#1a73e8;font-size:1.4rem">৳<?=number_format($totalPaid+$totalPending,2)?></div>
        <div class="label">Total Billed</div>
      </div>
    </div>
  </div>
</div>

<?php if($totalPending>0): ?>
<div class="alert alert-warning d-flex align-items-center gap-2">
  <i class="bi bi-exclamation-triangle-fill fs-5"></i>
  <div>You have <strong>৳<?=number_format($totalPending,2)?></strong> in pending fees. Please contact the accounts office.</div>
</div>
<?php endif; ?>

<div class="card"><div class="card-body p-0">
<table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Amount</th><th>Payment Date</th><th>Status</th></tr></thead>
  <tbody>
    <?php $i=1; if($fees&&$fees->num_rows>0): while($f=$fees->fetch_assoc()): ?>
    <tr>
      <td><?=$i++?></td>
      <td class="fw-semibold">৳<?=number_format($f['amount'],2)?></td>
      <td><?=$f['payment_date']?date('d M Y',strtotime($f['payment_date'])):'<span class="text-muted">—</span>'?></td>
      <td>
        <?php if($f['status']==='Paid'): ?>
          <span class="badge bg-success"><i class="bi bi-check me-1"></i>Paid</span>
        <?php else: ?>
          <span class="badge bg-danger"><i class="bi bi-clock me-1"></i>Pending</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; else: ?>
    <tr><td colspan="4" class="text-center text-muted py-4">No fee records found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div></div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
</body></html>
