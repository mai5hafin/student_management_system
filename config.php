<?php
// ============================================================
//  config.php — Database Connection & Global Config
// ============================================================

define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');          // XAMPP default: empty
define('DB_NAME',     'student_management_system');
define('BASE_URL',    'http://localhost/student_management_system/');
define('UPLOAD_PATH', __DIR__ . '/images/uploads/');
define('UPLOAD_URL',  BASE_URL . 'images/uploads/');

// --- Connect ---
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;color:red;padding:20px;">
         ❌ Database connection failed: ' . $conn->connect_error . '
         <br>Make sure XAMPP MySQL is running and the database is imported.
         </div>');
}
$conn->set_charset('utf8mb4');

// --- Session helper (start once) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
//  Helper Functions
// ============================================================

/** Redirect to a URL */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/** Sanitize input */
function clean(string $data): string {
    return htmlspecialchars(strip_tags(trim($data)));
}

/** Is user logged in? */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/** Require login — redirect to login page if not */
function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect(BASE_URL . 'login.php');
    }
}

/** Require a specific role */
function requireRole(string $role): void {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        redirect(BASE_URL . 'login.php?error=unauthorized');
    }
}

/** Flash message: set */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/** Flash message: get & clear */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** Render Bootstrap alert from flash */
function showFlash(): void {
    $f = getFlash();
    if ($f) {
        $map = ['success'=>'success','error'=>'danger','warning'=>'warning','info'=>'info'];
        $cls = $map[$f['type']] ?? 'info';
        echo "<div class='alert alert-{$cls} alert-dismissible fade show' role='alert'>
                {$f['msg']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
    }
}

/** Paginate query — returns [rows, total_pages, current_page] */
function paginate(mysqli $conn, string $sql, int $perPage = 10): array {
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $offset  = ($page - 1) * $perPage;
    $total   = $conn->query("SELECT COUNT(*) FROM ($sql) AS t")->fetch_row()[0];
    $pages   = (int)ceil($total / $perPage);
    $rows    = $conn->query("$sql LIMIT $perPage OFFSET $offset");
    return [$rows, $pages, $page];
}
