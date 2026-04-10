<?php
// ============================================================
//  login.php — Role-based Login Page
// ============================================================
require_once 'config.php';

// Already logged in → redirect to proper dashboard
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'Admin')   redirect(BASE_URL . 'pages/admin/dashboard.php');
    if ($role === 'Teacher') redirect(BASE_URL . 'pages/teacher/dashboard.php');
    if ($role === 'Student') redirect(BASE_URL . 'pages/student/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, username, email, password, role, student_id, teacher_id
             FROM Users WHERE username = ? LIMIT 1"
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session to prevent fixation
            session_regenerate_id(true);

            $_SESSION['user_id']    = $user['user_id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['email']      = $user['email'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['teacher_id'] = $user['teacher_id'];

            setFlash('success', 'Welcome back, ' . htmlspecialchars($user['username']) . '!');

            if ($user['role'] === 'Admin')   redirect(BASE_URL . 'pages/admin/dashboard.php');
            if ($user['role'] === 'Teacher') redirect(BASE_URL . 'pages/teacher/dashboard.php');
            redirect(BASE_URL . 'pages/student/dashboard.php');
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$pageError = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — Student Management System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="css/style.css">
<style>
  body {
    background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
  }
  .login-card {
    width: 100%; max-width: 420px;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,.3);
    overflow: hidden;
  }
  .login-header {
    background: linear-gradient(135deg, #1a73e8, #0d47a1);
    color: #fff; text-align: center; padding: 2rem;
  }
  .login-header .logo-icon {
    font-size: 3rem; display: block; margin-bottom: .5rem;
  }
  .login-body { padding: 2rem; }
  .input-group-text { background: #f0f4ff; border-right: none; }
  .form-control { border-left: none; }
  .form-control:focus { box-shadow: none; border-color: #dee2e6; }
  .btn-login {
    background: linear-gradient(135deg, #1a73e8, #0d47a1);
    border: none; color: #fff; width: 100%;
    padding: .75rem; border-radius: 8px; font-size: 1rem;
    transition: opacity .2s;
  }
  .btn-login:hover { opacity: .9; color: #fff; }
  .role-badge { font-size: .75rem; }
</style>
</head>
<body>

<div class="login-card card border-0">
  <!-- Header -->
  <div class="login-header">
    <i class="bi bi-mortarboard-fill logo-icon"></i>
    <h4 class="mb-0 fw-bold">Student Management System</h4>
    <small class="opacity-75">University DBMS Project</small>
  </div>

  <!-- Body -->
  <div class="login-body">

    <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($pageError === 'unauthorized'): ?>
      <div class="alert alert-warning py-2">
        <i class="bi bi-shield-exclamation me-1"></i>You are not authorized to view that page.
      </div>
    <?php endif; ?>

    <form method="POST" novalidate id="loginForm">
      <!-- Username -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Username</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input type="text" name="username" class="form-control"
                 placeholder="Enter username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 required autofocus>
        </div>
      </div>

      <!-- Password -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input type="password" name="password" id="passwordField"
                 class="form-control" placeholder="Enter password" required>
          <button type="button" class="btn btn-outline-secondary"
                  onclick="togglePwd()" title="Show/hide password">
            <i class="bi bi-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-login mt-2">
        <i class="bi bi-box-arrow-in-right me-1"></i>Login
      </button>
    </form>

    <hr class="my-3">

    <p class="text-center mb-2 text-muted small">Don't have a student account?</p>
    <a href="register.php" class="btn btn-outline-primary w-100">
      <i class="bi bi-person-plus me-1"></i>Register as Student
    </a>

    <!-- Demo credentials -->
    <div class="mt-3 p-2 bg-light rounded small">
      <strong>Demo Credentials (password: <code>password</code>)</strong>
      <div class="mt-1">
        <span class="badge bg-danger role-badge">Admin</span> admin &nbsp;
        <span class="badge bg-success role-badge">Teacher</span> mehedi_t &nbsp;
        <span class="badge bg-primary role-badge">Student</span> rafi_s
      </div>
    </div>

  </div><!-- /login-body -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  const f = document.getElementById('passwordField');
  const i = document.getElementById('eyeIcon');
  if (f.type === 'password') { f.type = 'text';     i.classList.replace('bi-eye','bi-eye-slash'); }
  else                       { f.type = 'password'; i.classList.replace('bi-eye-slash','bi-eye'); }
}

// Simple client-side validation
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const u = this.username.value.trim();
  const p = this.password.value.trim();
  if (!u || !p) { e.preventDefault(); alert('Please fill in all fields.'); }
});
</script>
</body>
</html>
