<?php
// index.php — redirect to login or appropriate dashboard
require_once 'config.php';

if (!isLoggedIn()) {
    redirect(BASE_URL . 'login.php');
}

switch ($_SESSION['role']) {
    case 'Admin':   redirect(BASE_URL . 'pages/admin/dashboard.php');
    case 'Teacher': redirect(BASE_URL . 'pages/teacher/dashboard.php');
    default:        redirect(BASE_URL . 'pages/student/dashboard.php');
}
