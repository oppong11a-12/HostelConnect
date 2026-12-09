<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'Booking Management';
$pageSubtitle = 'Monitor student hostel reservations, room allocations, amounts, and booking statuses';

$search       = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));

$bookings   = [];
$schemaNote = '';

if (!admin_table_exists($pdo, 'bookings')) {
    $schemaNote = 'The bookings table was not found in the active database.';
} else {
    $bIdCol      = admin_pick_column($pdo, 'bookings', ['booking_id', 'id']);
    $bRefCol     = admin_pick_column($pdo, 'bookings', ['booking_reference', 'reference', 'booking_code']);
    $bStudentCol = admin_pick_column($pdo, 'bookings', ['student_id', 'user_id']);
    $bRoomCol    = admin_pick_column($pdo, 'bookings', ['room_id']);
    $bHostelCol  = admin_pick_column($pdo, 'bookings', ['hostel_id']);
    $bAmountCol  = admin_pick_column($pdo, 'bookings', ['total_amount', 'amount', 'price', 'booking_amount']);
    $bDateCol    = admin_pick_column($pdo, 'bookings', ['booking_date', 'created_at', 'check_in_date', 'date_booked']);
    $bCheckInCol = admin_pick_column($pdo, 'bookings', ['check_in_date', 'start_date', 'move_in_date']);
    $bStatusCol  = admin_pick_column($pdo, 'bookings', ['booking_status', 'status', 'state']);

    $selects = [
        $bIdCol ? "b.`{$bIdCol}` AS booking_id" : "0 AS booking_id",
        $bRefCol ? "b.`{$bRefCol}` AS booking_ref" : "NULL AS booking_ref",
        $bAmountCol ? "b.`{$bAmountCol}` AS booking_amount" : "NULL AS booking_amount",
        $bDateCol ? "b.`{$bDateCol}` AS booking_date" : "NULL AS booking_date",
        $bCheckInCol ? "b.`{$bCheckInCol}` AS check_in_date" : "NULL AS check_in_date",
        $bStatusCol ? "b.`{$bStatusCol}` AS booking_status" : "'Recorded' AS booking_status",
    ];

    $joins = [];
    if ($bStudentCol && admin_table_exists($pdo, 'users')) {
        $selects[] = "u.full_name AS student_name, u.email AS student_email, u.phone_number AS student_phone";
        $joins[]   = "LEFT JOIN users u ON u.user_id = b.`{$bStudentCol}`";
    } else {
        $selects[] = "'Unknown Student' AS student_name, '' AS student_email, '' AS student_phone";
    }

    $roomJoined   = false;
    $roomHostelFk = null;
    if ($bRoomCol && admin_table_exists($pdo, 'rooms')) {
        $rIdCol       = admin_pick_column($pdo, 'rooms', ['room_id', 'id']);
        $rNumCol      = admin_pick_column($pdo, 'rooms', ['room_number', 'room_name', 'name', 'title']);
        $rTypeCol     = admin_pick_column($pdo, 'rooms', ['room_type', 'type', 'capacity']);
        $roomHostelFk = admin_pick_column($pdo, 'rooms', ['hostel_id']);
        if ($rIdCol) {
            $joins[]    = "LEFT JOIN rooms r ON r.`{$rIdCol}` = b.`{$bRoomCol}`";
            $roomJoined = true;
            $selects[]  = $rNumCol ? "r.`{$rNumCol}` AS room_label" : "CONCAT('Room #', r.`{$rIdCol}`) AS room_label";
            $selects[]  = $rTypeCol ? "r.`{$rTypeCol}` AS room_type" : "'' AS room_type";
        }
    }
    if (!$roomJoined) {
        $selects[] = ($bRoomCol ? "CONCAT('Room #', b.`{$bRoomCol}`) AS room_label" : "'N/A' AS room_label") . ", '' AS room_type";
    }

    if (admin_table_exists($pdo, 'hostels')) {
        $hIdCol   = admin_pick_column($pdo, 'hostels', ['hostel_id', 'id']);
        $hNameCol = admin_pick_column($pdo, 'hostels', ['hostel_name', 'name', 'title']);
        $hLocCol  = admin_pick_column($pdo, 'hostels', ['location', 'address']);
        if ($hIdCol && $hNameCol) {
            if ($bHostelCol) {
                $joins[]   = "LEFT JOIN hostels h ON h.`{$hIdCol}` = b.`{$bHostelCol}`";
                $selects[] = "h.`{$hNameCol}` AS hostel_name";
                $selects[] = $hLocCol ? "h.`{$hLocCol}` AS hostel_location" : "'' AS hostel_location";
            } elseif ($roomJoined && $roomHostelFk) {
                $joins[]   = "LEFT JOIN hostels h ON h.`{$hIdCol}` = r.`{$roomHostelFk}`";
                $selects[] = "h.`{$hNameCol}` AS hostel_name";
                $selects[] = $hLocCol ? "h.`{$hLocCol}` AS hostel_location" : "'' AS hostel_location";
            } else {
                $selects[] = "'N/A' AS hostel_name, '' AS hostel_location";
            }
        } else {
            $selects[] = "'N/A' AS hostel_name, '' AS hostel_location";
        }
    } else {
        $selects[] = "'N/A' AS hostel_name, '' AS hostel_location";
    }

    $where  = [];
    $params = [];
    if ($search !== '') {
        $sParts = [];
        if ($bStudentCol) {
            $sParts[] = "u.full_name LIKE :q";
            $sParts[] = "u.email LIKE :q";
        }
        if ($bRefCol) $sParts[] = "b.`{$bRefCol}` LIKE :q";
        if ($bIdCol)  $sParts[] = "CAST(b.`{$bIdCol}` AS CHAR) LIKE :q";
        if (!empty($sParts)) {
            $where[] = '(' . implode(' OR ', $sParts) . ')';
            $params[':q'] = '%' . $search . '%';
        }
    }
    if ($statusFilter !== '' && $bStatusCol) {
        $where[] = "LOWER(b.`{$bStatusCol}`) = LOWER(:st)";
        $params[':st'] = $statusFilter;
    }

    $sql = "SELECT " . implode(', ', $selects) . " FROM bookings b " . implode(' ', $joins);
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= $bIdCol ? " ORDER BY b.`{$bIdCol}` DESC" : "";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $bookings = $stmt->fetchAll();
    } catch (PDOException $e) {
        $schemaNote = 'Error loading bookings: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Student Hostel Bookings (<?= count($bookings) ?>)</h2>
            <p class="panel-desc">Complete reservation ledger linking students, hostels, room allocations, and statuses</p>
        </div>
    </div>

    <form method="GET" action="bookings.php" class="filter-bar">
        <div class="filter-group filter-grow">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search by student name, email, or booking reference...">
        </div>
        <div class="filter-group">
            <select name="status" class="form-control">
                <option value="">All Booking Statuses</option>
                <?php foreach (['Pending', 'Confirmed', 'Approved', 'Completed', 'Cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= strcasecmp($statusFilter, $st) === 0 ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="bookings.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($schemaNote !== ''): ?>
        <div class="alert alert-warning"><?= e($schemaNote) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Booking Ref</th>
                    <th>Student Details</th>
                    <th>Hostel</th>
                    <th>Room</th>
                    <th>Amount</th>
                    <th>Booking Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="7" class="empty-cell">No booking records found.</td></tr>
            <?php else: ?>
                <?php foreach ($bookings as $bk):
                    $ref = !empty($bk['booking_ref']) ? $bk['booking_ref'] : ('BK-' . str_pad((string)$bk['booking_id'], 5, '0', STR_PAD_LEFT));
                ?>
                    <tr>
                        <td class="cell-mono"><?= e($ref) ?></td>
                        <td>
                            <div class="cell-primary"><?= e($bk['student_name']) ?></div>
                            <?php if (!empty($bk['student_email'])): ?>
                                <div class="cell-secondary"><?= e($bk['student_email']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($bk['student_phone'])): ?>
                                <div class="cell-secondary"><?= e($bk['student_phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="cell-primary"><?= e($bk['hostel_name'] ?? 'N/A') ?></div>
                            <?php if (!empty($bk['hostel_location'])): ?>
                                <div class="cell-secondary"><?= e($bk['hostel_location']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="cell-primary"><?= e($bk['room_label']) ?></div>
                            <?php if (!empty($bk['room_type'])): ?>
                                <div class="cell-secondary"><?= e($bk['room_type']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="cell-primary">
                            <?= $bk['booking_amount'] !== null ? 'GHS ' . number_format((float)$bk['booking_amount'], 2) : '—' ?>
                        </td>
                        <td>
                            <div class="cell-primary"><?= admin_format_date($bk['booking_date']) ?></div>
                            <?php if (!empty($bk['check_in_date']) && $bk['check_in_date'] !== $bk['booking_date']): ?>
                                <div class="cell-secondary">Check-in: <?= e($bk['check_in_date']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= admin_status_badge($bk['booking_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
