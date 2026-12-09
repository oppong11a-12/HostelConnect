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

$adminId     = (int)$currentAdmin['user_id'];
$fullName    = trim((string)($_POST['full_name'] ?? ''));
$email       = trim((string)($_POST['email'] ?? ''));
$phoneNumber = trim((string)($_POST['phone_number'] ?? ''));

if ($fullName === '' || mb_strlen($fullName) < 2) {
    admin_set_flash('danger', 'Full name must contain at least 2 characters.');
    header('Location: ../profile.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    admin_set_flash('danger', 'Please provide a valid email address.');
    header('Location: ../profile.php');
    exit;
}

try {
    $dup = $pdo->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :id LIMIT 1");
    $dup->execute([':email' => $email, ':id' => $adminId]);
    if ($dup->fetch()) {
        admin_set_flash('danger', 'That email address is already in use by another account.');
        header('Location: ../profile.php');
        exit;
    }

    $upd = $pdo->prepare("UPDATE users SET full_name = :name, email = :email, phone_number = :phone WHERE user_id = :id AND role = 'Admin'");
    $upd->execute([
        ':name'  => $fullName,
        ':email' => $email,
        ':phone' => $phoneNumber,
        ':id'    => $adminId,
    ]);

    $_SESSION['full_name'] = $fullName;
    $_SESSION['email']     = $email;

    admin_set_flash('success', 'Administrator profile updated successfully.');
} catch (PDOException $e) {
    admin_set_flash('danger', 'Failed to update profile due to a database error.');
}

header('Location: ../profile.php');
exit;
