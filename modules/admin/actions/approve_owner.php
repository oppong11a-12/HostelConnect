<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_set_flash('danger', 'Invalid request method.');
    header('Location: ../owner_applications.php');
    exit;
}

if (!admin_verify_csrf($_POST['csrf_token'] ?? null)) {
    admin_set_flash('danger', 'Security validation failed (CSRF mismatch).');
    header('Location: ../owner_applications.php');
    exit;
}

$targetId   = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$redirectTo = $_POST['redirect_to'] ?? 'owner_applications.php';
if (!in_array($redirectTo, ['owner_applications.php', 'dashboard.php', 'users.php'], true)) {
    $redirectTo = 'owner_applications.php';
}

if (!$targetId || $targetId <= 0) {
    admin_set_flash('danger', 'Invalid Owner ID specified.');
    header('Location: ../' . $redirectTo);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT user_id, full_name, role, approval_status FROM users WHERE user_id = :id LIMIT 1");
    $stmt->execute([':id' => $targetId]);
    $user = $stmt->fetch();

    if (!$user || strcasecmp((string)$user['role'], 'Owner') !== 0) {
        admin_set_flash('danger', 'Owner account record not found.');
        header('Location: ../' . $redirectTo);
        exit;
    }

    $upd = $pdo->prepare("UPDATE users SET approval_status = 'Approved' WHERE user_id = :id AND role = 'Owner'");
    $upd->execute([':id' => $targetId]);

    admin_set_flash('success', 'Owner "' . $user['full_name'] . '" has been approved and granted Owner dashboard access.');
} catch (PDOException $e) {
    admin_set_flash('danger', 'Database error while approving owner.');
}

header('Location: ../' . $redirectTo);
exit;
