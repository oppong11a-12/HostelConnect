<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_set_flash('danger', 'Invalid request method.');
    header('Location: ../hostels.php');
    exit;
}

if (!admin_verify_csrf($_POST['csrf_token'] ?? null)) {
    admin_set_flash('danger', 'Security validation failed (CSRF mismatch).');
    header('Location: ../hostels.php');
    exit;
}

if (!admin_table_exists($pdo, 'hostels')) {
    admin_set_flash('danger', 'Hostels table does not exist.');
    header('Location: ../hostels.php');
    exit;
}

$actionType = trim((string)($_POST['action_type'] ?? ''));
$hostelId   = filter_input(INPUT_POST, 'hostel_id', FILTER_VALIDATE_INT);

$hIdCol     = admin_pick_column($pdo, 'hostels', ['hostel_id', 'id']);
$hNameCol   = admin_pick_column($pdo, 'hostels', ['hostel_name', 'name', 'title']);
$hStatusCol = admin_pick_column($pdo, 'hostels', ['status', 'listing_status', 'approval_status', 'is_active']);

if (!$hostelId || !$hIdCol) {
    admin_set_flash('danger', 'Invalid hostel identifier.');
    header('Location: ../hostels.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM hostels WHERE `{$hIdCol}` = :id LIMIT 1");
    $stmt->execute([':id' => $hostelId]);
    $hostel = $stmt->fetch();

    if (!$hostel) {
        admin_set_flash('danger', 'Hostel record not found.');
        header('Location: ../hostels.php');
        exit;
    }

    $hostelLabel = $hNameCol && !empty($hostel[$hNameCol]) ? $hostel[$hNameCol] : ('Hostel #' . $hostelId);

    // Toggle status if a status column exists in the schema
    if ($actionType === 'toggle_status') {
        if (!$hStatusCol) {
            admin_set_flash('warning', 'Your hostels table does not have a status/is_active column yet. Run admin_optional_migration.sql if you wish to enable listing status toggling.');
            header('Location: ../hostels.php');
            exit;
        }
        $targetState = trim((string)($_POST['target_state'] ?? ''));
        $upd = $pdo->prepare("UPDATE hostels SET `{$hStatusCol}` = :st WHERE `{$hIdCol}` = :id");
        $upd->execute([':st' => $targetState, ':id' => $hostelId]);
        admin_set_flash('success', 'Listing status for "' . $hostelLabel . '" updated.');
        header('Location: ../hostels.php');
        exit;
    }

    // Safe Deletion with Dependency Verification
    if ($actionType === 'delete_hostel') {
        $roomCount = 0;
        $bookingCount = 0;

        if (admin_table_exists($pdo, 'rooms')) {
            $rHostelFk = admin_pick_column($pdo, 'rooms', ['hostel_id', 'property_id']);
            if ($rHostelFk) {
                $chkR = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE `{$rHostelFk}` = :id");
                $chkR->execute([':id' => $hostelId]);
                $roomCount = (int)$chkR->fetchColumn();
            }
        }

        if (admin_table_exists($pdo, 'bookings')) {
            $bHostelFk = admin_pick_column($pdo, 'bookings', ['hostel_id']);
            if ($bHostelFk) {
                $chkB = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE `{$bHostelFk}` = :id");
                $chkB->execute([':id' => $hostelId]);
                $bookingCount = (int)$chkB->fetchColumn();
            } elseif (admin_table_exists($pdo, 'rooms')) {
                $bRoomFk   = admin_pick_column($pdo, 'bookings', ['room_id']);
                $rIdCol    = admin_pick_column($pdo, 'rooms', ['room_id', 'id']);
                $rHostelFk = admin_pick_column($pdo, 'rooms', ['hostel_id']);
                if ($bRoomFk && $rIdCol && $rHostelFk) {
                    $chkB = $pdo->prepare("SELECT COUNT(*) FROM bookings b INNER JOIN rooms r ON r.`{$rIdCol}` = b.`{$bRoomFk}` WHERE r.`{$rHostelFk}` = :id");
                    $chkB->execute([':id' => $hostelId]);
                    $bookingCount = (int)$chkB->fetchColumn();
                }
            }
        }

        if ($bookingCount > 0 || $roomCount > 0) {
            admin_set_flash('danger', 'Deletion Blocked: "' . $hostelLabel . '" has ' . $roomCount . ' room(s) and ' . $bookingCount . ' booking(s) attached. Remove dependent records first to maintain referential integrity.');
            header('Location: ../hostels.php');
            exit;
        }

        $del = $pdo->prepare("DELETE FROM hostels WHERE `{$hIdCol}` = :id LIMIT 1");
        $del->execute([':id' => $hostelId]);
        admin_set_flash('success', 'Empty hostel listing "' . $hostelLabel . '" deleted successfully.');
        header('Location: ../hostels.php');
        exit;
    }

    admin_set_flash('danger', 'Invalid hostel action requested.');
} catch (PDOException $e) {
    admin_set_flash('danger', 'Database error while processing hostel action.');
}

header('Location: ../hostels.php');
exit;
