<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_set_flash('danger', 'Invalid request method.');
    header('Location: ../users.php');
    exit;
}

if (!admin_verify_csrf($_POST['csrf_token'] ?? null)) {
    admin_set_flash('danger', 'Security validation failed (CSRF mismatch).');
    header('Location: ../users.php');
    exit;
}

$actionType   = trim((string)($_POST['action_type'] ?? ''));
$targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$adminId      = (int)$currentAdmin['user_id'];

if (!$targetUserId || $targetUserId <= 0) {
    admin_set_flash('danger', 'Invalid user account ID.');
    header('Location: ../users.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT user_id, full_name, role, approval_status FROM users WHERE user_id = :id LIMIT 1");
    $stmt->execute([':id' => $targetUserId]);
    $targetUser = $stmt->fetch();

    if (!$targetUser) {
        admin_set_flash('danger', 'Target user account does not exist.');
        header('Location: ../users.php');
        exit;
    }

    // Prevent self-modification or deletion of last admin
    if ($targetUserId === $adminId) {
        admin_set_flash('danger', 'Safety Guard: You cannot modify or delete your own active Administrator account.');
        header('Location: ../users.php');
        exit;
    }

    if ($actionType === 'update_status') {
        $newStatus = trim((string)($_POST['approval_status'] ?? ''));
        if (!in_array($newStatus, ['Approved', 'Pending', 'Rejected'], true)) {
            admin_set_flash('danger', 'Invalid approval status selected.');
            header('Location: ../users.php');
            exit;
        }
        if (strcasecmp((string)$targetUser['role'], 'Admin') === 0) {
            admin_set_flash('danger', 'Administrator status cannot be downgraded here.');
            header('Location: ../users.php');
            exit;
        }

        $upd = $pdo->prepare("UPDATE users SET approval_status = :st WHERE user_id = :id");
        $upd->execute([':st' => $newStatus, ':id' => $targetUserId]);
        admin_set_flash('success', 'Account status for "' . $targetUser['full_name'] . '" updated to ' . $newStatus . '.');
        header('Location: ../users.php');
        exit;
    }

    if ($actionType === 'delete_user') {
        if (strcasecmp((string)$targetUser['role'], 'Admin') === 0) {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin'")->fetchColumn();
            if ($adminCount <= 1) {
                admin_set_flash('danger', 'Safety Guard: Cannot delete the last remaining Administrator account.');
                header('Location: ../users.php');
                exit;
            }
        }

        // Check foreign key dependencies (hostels or bookings)
        $hasDependencies = false;
        if (admin_table_exists($pdo, 'hostels')) {
            $ownerCol = admin_pick_column($pdo, 'hostels', ['owner_id', 'user_id', 'landlord_id']);
            if ($ownerCol) {
                $chkH = $pdo->prepare("SELECT COUNT(*) FROM hostels WHERE `{$ownerCol}` = :id");
                $chkH->execute([':id' => $targetUserId]);
                if ((int)$chkH->fetchColumn() > 0) {
                    $hasDependencies = true;
                }
            }
        }
        if (!$hasDependencies && admin_table_exists($pdo, 'bookings')) {
            $stuCol = admin_pick_column($pdo, 'bookings', ['student_id', 'user_id']);
            if ($stuCol) {
                $chkB = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE `{$stuCol}` = :id");
                $chkB->execute([':id' => $targetUserId]);
                if ((int)$chkB->fetchColumn() > 0) {
                    $hasDependencies = true;
                }
            }
        }

        if ($hasDependencies) {
            admin_set_flash('danger', 'Cannot delete "' . $targetUser['full_name'] . '" because active hostels or bookings are linked to this account. Set status to Rejected instead.');
            header('Location: ../users.php');
            exit;
        }

        $del = $pdo->prepare("DELETE FROM users WHERE user_id = :id LIMIT 1");
        $del->execute([':id' => $targetUserId]);
        admin_set_flash('success', 'User account "' . $targetUser['full_name'] . '" permanently removed.');
        header('Location: ../users.php');
        exit;
    }

    admin_set_flash('danger', 'Unsupported user management action.');
} catch (PDOException $e) {
    admin_set_flash('danger', 'Database error while executing user action.');
}

header('Location: ../users.php');
exit;
