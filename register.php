<?php
// ============================================================
//  register.php — Student Self-Registration
// ============================================================
require_once 'config.php';

if (isLoggedIn()) redirect(BASE_URL . 'pages/student/dashboard.php');

$errors = [];
$success = '';

// Load departments for dropdown
$depts = $conn->query("SELECT dept_id, dept_name FROM Department ORDER BY dept_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- Collect & sanitize ----
    $name     = clean($_POST['name']     ?? '');
    $gender   = clean($_POST['gender']   ?? '');
    $dob      = clean($_POST['dob']      ?? '');
    $phone    = clean($_POST['phone']    ?? '');
    $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $address  = clean($_POST['address']  ?? '');
    $dept_id  = (int)($_POST['dept_id']  ?? 0);
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password']       ?? '';
    $confirm  = $_POST['confirm']        ?? '';

    // ---- Validate ----
    if (!$name)                          $errors[] = 'Full name is required.';
    if (!$gender)                        $errors[] = 'Gender is required.';
    if (!$dob)                           $errors[] = 'Date of birth is required.';
    if (!$phone)                         $errors[] = 'Phone number is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$dept_id)                       $errors[] = 'Please select a department.';
    if (strlen($username) < 4)           $errors[] = 'Username must be at least 4 characters.';
    if (strlen($password) < 6)           $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)          $errors[] = 'Passwords do not match.';

    // Check email & username uniqueness
    $chk = $conn->prepare("SELECT user_id FROM Users WHERE username = ? LIMIT 1");
    $chk->bind_param('s', $username);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) $errors[] = 'Username already taken.';
    $chk->close();

    $chk2 = $conn->prepare("SELECT student_id FROM Student WHERE email = ? LIMIT 1");
    $chk2->bind_param('s', $email);
    $chk2->execute();
    if ($chk2->get_result()->num_rows > 0) $errors[] = 'Email already registered.';
    $chk2->close();

    // ---- Photo upload ----
    $photoName = 'default.png';
    if (!empty($_FILES['photo']['name'])) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $ftype   = $_FILES['photo']['type'];
        $fsize   = $_FILES['photo']['size'];

        if (!in_array($ftype, $allowed)) {
            $errors[] = 'Photo must be JPG, PNG, GIF, or WEBP.';
        } elseif ($fsize > 2 * 1024 * 1024) {
            $errors[] = 'Photo must be under 2 MB.';
        } else {
            $ext       = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photoName = 'student_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_PATH . $photoName)) {
                $errors[] = 'Photo upload failed. Check folder permissions.';
                $photoName = 'default.png';
            }
        }
    }

    // ---- Save if no errors ----
    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // Insert Student
            $s = $conn->prepare(
                "INSERT INTO Student (name,gender,date_of_birth,phone,email,address,photo,dept_id)
                 VALUES (?,?,?,?,?,?,?,?)"
            );
            $s->bind_param('sssssssi', $name,$gender,$dob,$phone,$email,$address,$photoName,$dept_id);
            $s->execute();
            $newStudentId = $conn->insert_id;
            $s->close();

            // Insert User
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $u = $conn->prepare(
                "INSERT INTO Users (username,email,password,role,student_id)
                 VALUES (?,?,?,'Student',?)"
            );
            $u->bind_param('sssi', $username,$email,$hash,$newStudentId);
            $u->execute();
            $u->close();

            $conn->commit();
            setFlash('success', '✅ Registration successful! You can now log in.');
            redirect(BASE_URL . 'login.php');

        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — Student Management System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="css/style.css">
<style>
  body {
    background: linear-gradient(135deg,#1a73e8 0%,#0d47a1 100%);
    min-height:100vh; padding:40px 0;
  }
  .reg-card { border-radius:16px; box-shadow:0 20px 60px rgba(0,0,0,.3); overflow:hidden; }
  .reg-header {
    background:linear-gradient(135deg,#1a73e8,#0d47a1);
    color:#fff; text-align:center; padding:1.5rem;
  }
  .reg-body { padding:2rem; }
  .section-title {
    font-size:.8rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.08em; color:#1a73e8; margin-bottom:1rem;
    border-bottom:2px solid #e8f0fe; padding-bottom:.4rem;
  }
  .preview-wrap { text-align:center; margin-bottom:1rem; }
  .preview-wrap img { width:100px; height:100px; border-radius:50%; object-fit:cover;
                      border:3px solid #1a73e8; }
  .btn-register {
    background:linear-gradient(135deg,#1a73e8,#0d47a1);
    border:none; color:#fff; width:100%;
    padding:.75rem; border-radius:8px; font-size:1rem;
  }
  .btn-register:hover { opacity:.9; color:#fff; }
</style>
</head>
<body>
<div class="container">
<div class="row justify-content-center">
<div class="col-lg-8">

<div class="reg-card card border-0">
  <div class="reg-header">
    <i class="bi bi-person-plus-fill" style="font-size:2.5rem"></i>
    <h4 class="mb-0 fw-bold mt-2">Student Registration</h4>
    <small class="opacity-75">Create your student account</small>
  </div>

  <div class="reg-body">

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
          <?php foreach($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" novalidate id="regForm">

      <!-- Personal Info -->
      <p class="section-title"><i class="bi bi-person me-1"></i>Personal Information</p>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
          <select name="gender" class="form-select" required>
            <option value="">Select</option>
            <option value="Male"   <?= (($_POST['gender']??'')==='Male'  ?'selected':'') ?>>Male</option>
            <option value="Female" <?= (($_POST['gender']??'')==='Female'?'selected':'') ?>>Female</option>
            <option value="Other"  <?= (($_POST['gender']??'')==='Other' ?'selected':'') ?>>Other</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
          <input type="date" name="dob" class="form-control"
                 value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Phone <span class="text-danger">*</span></label>
          <input type="text" name="phone" class="form-control"
                 value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
          <select name="dept_id" class="form-select" required>
            <option value="">-- Select Department --</option>
            <?php $depts->data_seek(0); while($d = $depts->fetch_assoc()): ?>
              <option value="<?= $d['dept_id'] ?>"
                <?= (($_POST['dept_id']??'')==$d['dept_id']?'selected':'') ?>>
                <?= htmlspecialchars($d['dept_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Address</label>
          <input type="text" name="address" class="form-control"
                 value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
        </div>
      </div>

      <!-- Photo -->
      <p class="section-title"><i class="bi bi-camera me-1"></i>Profile Photo</p>
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="preview-wrap">
            <img src="images/default.png" id="photoPreview" alt="Preview">
            <div class="mt-2">
              <input type="file" name="photo" id="photoInput"
                     class="form-control" accept="image/*">
              <small class="text-muted">Max 2MB — JPG/PNG/GIF</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Account Info -->
      <p class="section-title"><i class="bi bi-shield-lock me-1"></i>Account Credentials</p>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
          <input type="text" name="username" class="form-control" minlength="4"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
          <input type="password" name="password" id="pwd" class="form-control"
                 minlength="6" required>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
          <input type="password" name="confirm" id="cpwd" class="form-control" required>
        </div>
        <!-- Password strength bar -->
        <div class="col-12">
          <div class="progress" style="height:5px">
            <div class="progress-bar" id="strengthBar" style="width:0%"></div>
          </div>
          <small id="strengthText" class="text-muted"></small>
        </div>
      </div>

      <button type="submit" class="btn btn-register">
        <i class="bi bi-person-check me-1"></i>Create Account
      </button>

      <p class="text-center mt-3 mb-0">
        Already have an account? <a href="login.php">Login here</a>
      </p>
    </form>

  </div><!-- /reg-body -->
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Photo preview
document.getElementById('photoInput').addEventListener('change', function() {
  const f = this.files[0];
  if (f) {
    const reader = new FileReader();
    reader.onload = e => document.getElementById('photoPreview').src = e.target.result;
    reader.readAsDataURL(f);
  }
});

// Password strength
document.getElementById('pwd').addEventListener('input', function() {
  const v = this.value;
  const bar  = document.getElementById('strengthBar');
  const text = document.getElementById('strengthText');
  let strength = 0;
  if (v.length >= 6)  strength++;
  if (v.length >= 10) strength++;
  if (/[A-Z]/.test(v)) strength++;
  if (/[0-9]/.test(v)) strength++;
  if (/[^A-Za-z0-9]/.test(v)) strength++;
  const pct   = ['0%','20%','40%','60%','80%','100%'][strength];
  const color = ['','#dc3545','#fd7e14','#ffc107','#20c997','#198754'][strength];
  const label = ['','Very Weak','Weak','Fair','Good','Strong'][strength];
  bar.style.width = pct; bar.style.backgroundColor = color;
  text.textContent = label ? 'Strength: ' + label : '';
});

// Confirm password match
document.getElementById('regForm').addEventListener('submit', function(e) {
  const p = document.getElementById('pwd').value;
  const c = document.getElementById('cpwd').value;
  if (p !== c) {
    e.preventDefault();
    alert('Passwords do not match!');
    document.getElementById('cpwd').focus();
  }
});
</script>
</body>
</html>
