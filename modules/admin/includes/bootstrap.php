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

// Resolve htdocs root (htdocs/modules/admin/includes -> htdocs)
$projectRoot = dirname(__DIR__, 3);

// Load existing database connection ($pdo)
$dbConfigPath = $projectRoot . '/config/database.php';
if (file_exists($dbConfigPath)) {
    require_once $dbConfigPath;
} else {
    http_response_code(500);
    exit('Configuration Error: config/database.php could not be located.');
}

// Load existing authentication & role helpers if present
if (file_exists($projectRoot . '/config/auth_check.php')) {
    require_once $projectRoot . '/config/auth_check.php';
}
if (file_exists($projectRoot . '/config/role_check.php')) {
    require_once $projectRoot . '/config/role_check.php';
}

// Ensure $pdo is available
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (isset($conn) && ($conn instanceof PDO)) {
        $pdo = $conn;
    } elseif (function_exists('getDBConnection')) {
        $pdo = getDBConnection();
    } else {
        http_response_code(500);
        exit('Database Connection Error: Active PDO instance ($pdo) is unavailable.');
    }
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Enforce Admin Access Control
$sessionUserId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$sessionRole   = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';

if (!$sessionUserId) {
    $loginPath = file_exists($projectRoot . '/modules/authentication/login.php')
        ? '../../modules/authentication/login.php'
        : '../../index.php';
    header('Location: ' . $loginPath);
    exit;
}

if (strcasecmp((string)$sessionRole, 'Admin') !== 0) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>403 Forbidden · HostelConnect</title>';
    echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;}';
    echo '.box{background:#fff;border:1px solid #e2e8f0;border-radius:12px;max-width:460px;padding:32px;text-align:center;box-shadow:0 4px 12px rgba(15,23,42,0.06);}';
    echo 'h1{margin:0 0 8px;font-size:22px;color:#dc2626;}p{color:#475569;font-size:14px;line-height:1.6;margin:0 0 20px;}';
    echo 'a{display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:600;font-size:14px;}</style></head>';
    echo '<body><div class="box"><h1>403 Forbidden</h1><p>Access Denied. The HostelConnect Admin Control Center is restricted strictly to authorized Administrators.</p><a href="../../index.php">Return to Home</a></div></body></html>';
    exit;
}

// Verify Admin account against live database state
try {
    $stmtAdmin = $pdo->prepare("SELECT user_id, full_name, email, phone_number, role, approval_status, created_at FROM users WHERE user_id = :uid LIMIT 1");
    $stmtAdmin->execute([':uid' => $sessionUserId]);
    $currentAdmin = $stmtAdmin->fetch();

    if (!$currentAdmin || strcasecmp((string)$currentAdmin['role'], 'Admin') !== 0) {
        http_response_code(403);
        session_unset();
        session_destroy();
        exit('403 Forbidden: Administrator privileges revoked or invalid.');
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Security verification error.');
}

// CSRF Protection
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

// Output Escaping
function e($val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

// Flash Messaging
function admin_set_flash(string $type, string $message): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_get_flash(): ?array {
    if (!empty($_SESSION['admin_flash'])) {
        $f = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        return $f;
    }
    return null;
}

// Live Schema Inspection Helpers (INFORMATION_SCHEMA)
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
    $colCache[$table] = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    return $colCache[$table];
}

function admin_pick_column(PDO $pdo, string $table, array $candidates): ?string {
    $cols = admin_get_columns($pdo, $table);
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) {
            return $c;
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
    $raw = trim((string)$status);
    $low = strtolower($raw);
    $cls = 'badge-neutral';
    if (in_array($low, ['approved', 'confirmed', 'completed', 'paid', 'success', 'successful', 'active', 'available'], true)) {
        $cls = 'badge-success';
    } elseif (in_array($low, ['pending', 'processing', 'awaiting', 'reserved'], true)) {
        $cls = 'badge-warning';
    } elseif (in_array($low, ['rejected', 'cancelled', 'canceled', 'failed', 'declined', 'inactive', 'disabled', 'flagged', 'full'], true)) {
        $cls = 'badge-danger';
    }
    return '<span class="badge ' . $cls . '">' . e($raw !== '' ? ucfirst($raw) : 'Unknown') . '</span>';
}

// Global Pending Owner Count for Sidebar Notification Badge
$pendingOwnersCount = 0;
try {
    $pendingOwnersCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Owner' AND approval_status = 'Pending'")->fetchColumn();
} catch (PDOException $e) {
    $pendingOwnersCount = 0;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
