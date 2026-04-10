<?php
// ============================================================
//  includes/layout.php
//  Usage at top of every page:
//    $pageTitle   = 'Page Name';
//    $activeMenu  = 'students';   // matches data-menu on sidebar links
//    require ROOT . '/includes/layout.php';
//  Then call layoutClose() at the bottom.
// ============================================================
if (!defined('ROOT')) define('ROOT', dirname(__DIR__));
require_once ROOT . '/config.php';
requireLogin();

$role      = $_SESSION['role'];
$username  = htmlspecialchars($_SESSION['username']);
$pageTitle = $pageTitle ?? 'Dashboard';

// Photo
$photoSrc = BASE_URL . 'images/default.png';
if ($role === 'Student' && !empty($_SESSION['student_id'])) {
    $r = $conn->query("SELECT photo FROM Student WHERE student_id=" . (int)$_SESSION['student_id']);
    if ($r && $row = $r->fetch_assoc()) {
        if ($row['photo'] && $row['photo'] !== 'default.png') {
            $photoSrc = UPLOAD_URL . htmlspecialchars($row['photo']);
        }
    }
}

function layoutClose(): void { echo '</div></div></div>'; }

$roleColor = match($role) {
    'Admin'   => 'danger',
    'Teacher' => 'success',
    default   => 'primary',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> — SMS</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div id="sidebarOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1039"></div>

<!-- ===== SIDEBAR ===== -->
<nav class="sidebar" id="sidebar">
  <a href="<?= BASE_URL ?>" class="sidebar-brand">
    <i class="bi bi-mortarboard-fill"></i>
    <span>SMS<small>Student Management</small></span>
  </a>

  <?php if ($role === 'Admin'): ?>
  <p class="sidebar-section">Main</p>
  <div class="sidebar-nav">
    <a href="<?= BASE_URL ?>pages/admin/dashboard.php"    data-menu="dashboard">
      <i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="<?= BASE_URL ?>pages/admin/students.php"     data-menu="students">
      <i class="bi bi-people"></i> Students</a>
    <a href="<?= BASE_URL ?>pages/admin/teachers.php"     data-menu="teachers">
      <i class="bi bi-person-badge"></i> Teachers</a>
    <a href="<?= BASE_URL ?>pages/admin/departments.php"  data-menu="departments">
      <i class="bi bi-building"></i> Departments</a>
    <a href="<?= BASE_URL ?>pages/admin/courses.php"      data-menu="courses">
      <i class="bi bi-book"></i> Courses</a>
  </div>
  <p class="sidebar-section">Academic</p>
  <div class="sidebar-nav">
    <a href="<?= BASE_URL ?>pages/admin/enrollments.php"  data-menu="enrollments">
      <i class="bi bi-journal-plus"></i> Enrollments</a>
    <a href="<?= BASE_URL ?>pages/admin/results.php"      data-menu="results">
      <i class="bi bi-award"></i> Results</a>
    <a href="<?= BASE_URL ?>pages/admin/attendance.php"   data-menu="attendance">
      <i class="bi bi-calendar-check"></i> Attendance</a>
    <a href="<?= BASE_URL ?>pages/admin/fees.php"         data-menu="fees">
      <i class="bi bi-cash-coin"></i> Fees</a>
  </div>
  <p class="sidebar-section">Reports</p>
  <div class="sidebar-nav">
    <a href="<?= BASE_URL ?>pages/admin/reports.php"      data-menu="reports">
      <i class="bi bi-file-earmark-bar-graph"></i> Reports</a>
  </div>

  <?php elseif ($role === 'Teacher'): ?>
  <p class="sidebar-section">Teacher Panel</p>
  <div class="sidebar-nav">
    <a href="<?= BASE_URL ?>pages/teacher/dashboard.php"  data-menu="dashboard">
      <i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="<?= BASE_URL ?>pages/teacher/marks.php"      data-menu="marks">
      <i class="bi bi-pencil-square"></i> Enter Marks</a>
    <a href="<?= BASE_URL ?>pages/teacher/attendance.php" data-menu="attendance">
      <i class="bi bi-calendar-check"></i> Mark Attendance</a>
    <a href="<?= BASE_URL ?>pages/teacher/students.php"   data-menu="students">
      <i class="bi bi-people"></i> My Students</a>
  </div>

  <?php else: // Student ?>
  <p class="sidebar-section">Student Panel</p>
  <div class="sidebar-nav">
    <a href="<?= BASE_URL ?>pages/student/dashboard.php"  data-menu="dashboard">
      <i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="<?= BASE_URL ?>pages/student/profile.php"    data-menu="profile">
      <i class="bi bi-person-circle"></i> My Profile</a>
    <a href="<?= BASE_URL ?>pages/student/courses.php"    data-menu="courses">
      <i class="bi bi-book"></i> My Courses</a>
    <a href="<?= BASE_URL ?>pages/student/results.php"    data-menu="results">
      <i class="bi bi-award"></i> Results & GPA</a>
    <a href="<?= BASE_URL ?>pages/student/attendance.php" data-menu="attendance">
      <i class="bi bi-calendar-check"></i> Attendance</a>
    <a href="<?= BASE_URL ?>pages/student/fees.php"       data-menu="fees">
      <i class="bi bi-cash-coin"></i> Fee Status</a>
  </div>
  <?php endif; ?>

  <!-- Logout -->
  <div class="sidebar-nav mt-3 border-top border-secondary pt-2">
    <a href="<?= BASE_URL ?>logout.php">
      <i class="bi bi-box-arrow-left"></i> Logout</a>
  </div>
</nav>
<!-- ===== /SIDEBAR ===== -->

<!-- ===== MAIN ===== -->
<div class="main-content">

  <!-- Top Bar -->
  <div class="topbar">
    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="topbar-title"><?= htmlspecialchars($pageTitle) ?></span>
    </div>
    <div class="topbar-right">
      <img src="<?= $photoSrc ?>" class="topbar-avatar" alt="avatar">
      <div>
        <div class="topbar-user"><?= $username ?></div>
        <span class="badge bg-<?= $roleColor ?> topbar-role"><?= $role ?></span>
      </div>
      <a href="<?= BASE_URL ?>logout.php" class="btn btn-sm btn-outline-danger"
         title="Logout"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>

  <!-- Page Content -->
  <div class="page-content">
    <?php showFlash(); ?>
    <!-- PAGE BODY STARTS HERE — closed by layoutClose() -->
