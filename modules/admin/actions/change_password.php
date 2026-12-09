<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_set_flash('danger', 'Invalid request method.');
    header('Location: ../profile.php');
    exit;
}

if (!admin_verify_csrf($_POST['csrf_token'] ?? null)) {
    admin_set_flash('danger', 'Security validation failed (CSRF mismatch).');
    header('Location: ../profile.php');
    exit;
}

$adminId         = (int)$currentAdmin['user_id'];
$currentPassword = (string)($_POST['current_password'] ?? '');
$newPassword     = (string)($_POST['new_password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    admin_set_flash('danger', 'All password fields are required.');
    header('Location: ../profile.php');
    exit;
}

if (strlen($newPassword) < 8) {
    admin_set_flash('danger', 'New password must be at least 8 characters long.');
    header('Location: ../profile.php');
    exit;
}

if ($newPassword !== $confirmPassword) {
    admin_set_flash('danger', 'New password and confirmation password do not match.');
    header('Location: ../profile.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = :id AND role = 'Admin' LIMIT 1");
    $stmt->execute([':id' => $adminId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, (string)$row['password'])) {
        admin_set_flash('danger', 'Current password verification failed.');
        header('Location: ../profile.php');
        exit;
    }

    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE users SET password = :hash WHERE user_id = :id AND role = 'Admin'");
    $upd->execute([':hash' => $hashed, ':id' => $adminId]);

    session_regenerate_id(true);
    admin_set_flash('success', 'Password changed securely and session regenerated.');
} catch (PDOException $e) {
    admin_set_flash('danger', 'Unable to update password due to a database error.');
}

header('Location: ../profile.php');
exit;
