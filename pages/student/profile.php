<?php
define('ROOT', dirname(__DIR__, 2));
require_once ROOT . '/config.php';
requireRole('Student');

$pageTitle  = 'My Profile';
$activeMenu = 'profile';
$sid = (int)$_SESSION['student_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $phone   = clean($_POST['phone']??'');
    $address = clean($_POST['address']??'');
    $photo   = $_POST['existing_photo']??'default.png';

    if (!empty($_FILES['photo']['name'])) {
        $allowed=['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($_FILES['photo']['type'],$allowed)) { $errors[]='Invalid photo type.'; }
        elseif ($_FILES['photo']['size']>2*1024*1024) { $errors[]='Photo max 2MB.'; }
        else {
            $ext=pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION);
            $photo='student_'.$sid.'_'.time().'.'.$ext;
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH,0755,true);
            move_uploaded_file($_FILES['photo']['tmp_name'],UPLOAD_PATH.$photo);
        }
    }
    // Change password
    $newpass = $_POST['new_password']??'';
    $confirm = $_POST['confirm_password']??'';
    if ($newpass) {
        if (strlen($newpass)<6) { $errors[]='Password min 6 chars.'; }
        elseif ($newpass!==$confirm) { $errors[]='Passwords do not match.'; }
    }

    if (empty($errors)) {
        $u=$conn->prepare("UPDATE Student SET phone=?,address=?,photo=? WHERE student_id=?");
        $u->bind_param('sssi',$phone,$address,$photo,$sid); $u->execute(); $u->close();
        if ($newpass) {
            $hash=password_hash($newpass,PASSWORD_DEFAULT);
            $p=$conn->prepare("UPDATE Users SET password=? WHERE student_id=?");
            $p->bind_param('si',$hash,$sid); $p->execute(); $p->close();
        }
        setFlash('success','Profile updated successfully.');
        redirect(BASE_URL.'pages/student/profile.php');
    }
}

$r=$conn->prepare("SELECT s.*,d.dept_name FROM Student s LEFT JOIN Department d ON s.dept_id=d.dept_id WHERE s.student_id=?");
$r->bind_param('i',$sid); $r->execute();
$student=$r->get_result()->fetch_assoc(); $r->close();

require_once ROOT . '/includes/layout.php';
?>
<div class="page-header"><h4><i class="bi bi-person-circle me-2"></i>My Profile</h4></div>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?=htmlspecialchars($e)?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
  <!-- Photo card -->
  <div class="col-md-3">
    <div class="card text-center">
      <div class="card-body py-4">
        <?php $src=(!empty($student['photo'])&&$student['photo']!=='default.png')?UPLOAD_URL.htmlspecialchars($student['photo']):BASE_URL.'images/default.png'; ?>
        <img src="<?=$src?>" id="photoPreview" class="profile-photo-lg mb-3" onerror="this.src='<?=BASE_URL?>images/default.png'">
        <h5 class="fw-bold mb-0"><?=htmlspecialchars($student['name'])?></h5>
        <p class="text-muted small"><?=htmlspecialchars($student['dept_name']??'—')?></p>
        <span class="badge bg-primary">Student</span>
      </div>
    </div>
  </div>

  <!-- Edit form -->
  <div class="col-md-9">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-pencil me-2"></i>Edit Profile</div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="existing_photo" value="<?=htmlspecialchars($student['photo']??'default.png')?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name</label>
              <input type="text" class="form-control" value="<?=htmlspecialchars($student['name'])?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" value="<?=htmlspecialchars($student['email'])?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($student['phone']??'')?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <input type="text" class="form-control" value="<?=htmlspecialchars($student['dept_name']??'—')?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label">Date of Birth</label>
              <input type="text" class="form-control" value="<?=$student['date_of_birth']??''?>" disabled>
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <input type="text" name="address" class="form-control" value="<?=htmlspecialchars($student['address']??'')?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Profile Photo</label>
              <input type="file" name="photo" id="photoInput" class="form-control" accept="image/*">
              <small class="text-muted">Max 2MB</small>
            </div>
          </div>
          <hr>
          <p class="fw-semibold mb-2"><i class="bi bi-shield-lock me-1"></i>Change Password <small class="text-muted fw-normal">(leave blank to keep current)</small></p>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Min 6 characters">
            </div>
            <div class="col-md-6">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="confirm_password" class="form-control">
            </div>
          </div>
          <div class="mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Profile</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php layoutClose(); ?>
<script src="<?=BASE_URL?>js/main.js"></script>
<script>
document.getElementById('photoInput').addEventListener('change',function(){
  const f=this.files[0];if(f){const r=new FileReader();r.onload=e=>document.getElementById('photoPreview').src=e.target.result;r.readAsDataURL(f);}
});
</script>
</body></html>
