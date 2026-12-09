<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// Security Headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Resolve project root (HostelConnect/modules/admin/includes -> HostelConnect)
$projectRoot = dirname(__DIR__, 3);

// Load existing database connection
$dbConfigPath = $projectRoot . '/config/database.php';
if (file_exists($dbConfigPath)) {
    require_once $dbConfigPath;
} else {
    http_response_code(500);
    exit('Configuration error: config/database.php not found.');
}

// Load existing auth/role checks if present
$authCheckPath = $projectRoot . '/config/auth_check.php';
if (file_exists($authCheckPath)) {
    require_once $authCheckPath;
}
$roleCheckPath = $projectRoot . '/config/role_check.php';
if (file_exists($roleCheckPath)) {
    require_once $roleCheckPath;
}

// Normalize PDO variable ($pdo or $conn)
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (isset($conn) && ($conn instanceof PDO)) {
        $pdo = $conn;
    } elseif (function_exists('getDBConnection')) {
        $pdo = getDBConnection();
    } else {
        http_response_code(500);
        exit('Database connection error: Active PDO instance not found.');
    }
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Enforce strict Admin session & RBAC (in case external auth_check did not redirect)
$sessionUserId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$sessionRole   = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';

if (!$sessionUserId || strcasecmp((string)$sessionRole, 'Admin') !== 0) {
    // Attempt redirect to standard login paths
    $loginUrl = '../../modules/authentication/login.php';
    if (!file_exists($projectRoot . '/modules/authentication/login.php')) {
        $loginUrl = '../../index.php';
    }
    header('Location: ' . $loginUrl);
    exit;
}

// Verify current admin record directly from database to prevent stale session privileges
try {
    $stmtAdmin = $pdo->prepare("SELECT user_id, full_name, email, phone_number, role, approval_status, created_at FROM users WHERE user_id = :uid LIMIT 1");
    $stmtAdmin->execute([':uid' => $sessionUserId]);
    $currentAdmin = $stmtAdmin->fetch();

    if (!$currentAdmin || strcasecmp((string)$currentAdmin['role'], 'Admin') !== 0) {
        session_unset();
        session_destroy();
        header('Location: ../../index.php');
        exit;
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Authentication verification failed.');
}

// CSRF Protection Helpers
if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

function admin_csrf_token(): string {
    return $_SESSION['admin_csrf_token'];
}

function admin_csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function admin_verify_csrf(?string $token): bool {
    if (empty($token) || empty($_SESSION['admin_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['admin_csrf_token'], $token);
}

// Output Escaping Helper
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Flash Messaging Helpers
function admin_set_flash(string $type, string $message): void {
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function admin_get_flash(): ?array {
    if (!empty($_SESSION['admin_flash'])) {
        $flash = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        return $flash;
    }
    return null;
}

// Schema-Aware Helper Utilities (inspects INFORMATION_SCHEMA safely)
function admin_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t");
    $stmt->execute([':t' => $table]);
    $cache[$table] = ((int)$stmt->fetchColumn() > 0);
    return $cache[$table];
}

function admin_get_columns(PDO $pdo, string $table): array {
    static $colCache = [];
    if (isset($colCache[$table])) {
        return $colCache[$table];
    }
    if (!admin_table_exists($pdo, $table)) {
        $colCache[$table] = [];
        return [];
    }
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t");
    $stmt->execute([':t' => $table]);
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $colCache[$table] = $cols ?: [];
    return $colCache[$table];
}

function admin_pick_column(PDO $pdo, string $table, array $candidates): ?string {
    $cols = admin_get_columns($pdo, $table);
    foreach ($candidates as $cand) {
        if (in_array($cand, $cols, true)) {
            return $cand;
        }
    }
    return null;
}

function admin_format_date(?string $dateStr): string {
    if (empty($dateStr)) {
        return 'N/A';
    }
    $ts = strtotime($dateStr);
    return $ts ? date('M d, Y · H:i', $ts) : e($dateStr);
}

function admin_status_badge(?string $status): string {
    $s = trim((string)$status);
    $lower = strtolower($s);
    $class = 'badge-neutral';
    if (in_array($lower, ['approved', 'confirmed', 'completed', 'paid', 'success', 'successful', 'active', 'available'], true)) {
        $class = 'badge-success';
    } elseif (in_array($lower, ['pending', 'processing', 'awaiting', 'reserved'], true)) {
        $class = 'badge-warning';
    } elseif (in_array($lower, ['rejected', 'cancelled', 'canceled', 'failed', 'declined', 'inactive', 'full'], true)) {
        $class = 'badge-danger';
    }
    return '<span class="badge ' . $class . '">' . e($s !== '' ? ucfirst($s) : 'Unknown') . '</span>';
}

// Compute Pending Owner count globally for sidebar badge
$pendingOwnersCount = 0;
try {
    $stmtPending = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Owner' AND approval_status = 'Pending'");
    $pendingOwnersCount = (int)$stmtPending->fetchColumn();
} catch (PDOException $e) {
    $pendingOwnersCount = 0;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
