<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'Hostel & Room Management';
$pageSubtitle = 'Monitor listed hostels, university coverage, owners, room availability, and listing status';

$search    = trim((string)($_GET['q'] ?? ''));
$uniFilter = trim((string)($_GET['university'] ?? ''));
$inspectId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);

$hostels      = [];
$universities = [];
$schemaNote   = '';
$hasStatusCol = false;

if (admin_table_exists($pdo, 'universities')) {
    $uIdCol   = admin_pick_column($pdo, 'universities', ['university_id', 'id']);
    $uNameCol = admin_pick_column($pdo, 'universities', ['university_name', 'name', 'title', 'short_name']);
    if ($uIdCol && $uNameCol) {
        try {
            $universities = $pdo->query("SELECT `{$uIdCol}` AS uid, `{$uNameCol}` AS uname FROM universities ORDER BY `{$uNameCol}` ASC")->fetchAll();
        } catch (PDOException $e) {}
    }
}

if (!admin_table_exists($pdo, 'hostels')) {
    $schemaNote = 'The hostels table was not found in the active database.';
} else {
    $hIdCol     = admin_pick_column($pdo, 'hostels', ['hostel_id', 'id']);
    $hNameCol   = admin_pick_column($pdo, 'hostels', ['hostel_name', 'name', 'title']);
    $hLocCol    = admin_pick_column($pdo, 'hostels', ['location', 'address', 'town', 'city', 'campus_location']);
    $hDescCol   = admin_pick_column($pdo, 'hostels', ['description', 'details', 'overview']);
    $hImgCol    = admin_pick_column($pdo, 'hostels', ['image_url', 'image', 'photo', 'cover_image', 'main_image']);
    $hOwnerCol  = admin_pick_column($pdo, 'hostels', ['owner_id', 'user_id', 'landlord_id']);
    $hUniCol    = admin_pick_column($pdo, 'hostels', ['university_id', 'uni_id']);
    $hStatusCol = admin_pick_column($pdo, 'hostels', ['status', 'listing_status', 'approval_status', 'is_active']);
    $hDateCol   = admin_pick_column($pdo, 'hostels', ['created_at', 'date_added']);

    $hasStatusCol = ($hStatusCol !== null);

    $selects = [
        $hIdCol ? "h.`{$hIdCol}` AS hostel_id" : "0 AS hostel_id",
        $hNameCol ? "h.`{$hNameCol}` AS hostel_name" : "'Hostel' AS hostel_name",
        $hLocCol ? "h.`{$hLocCol}` AS location" : "'Not specified' AS location",
        $hDescCol ? "h.`{$hDescCol}` AS description" : "'' AS description",
        $hImgCol ? "h.`{$hImgCol}` AS image_path" : "NULL AS image_path",
        $hStatusCol ? "h.`{$hStatusCol}` AS listing_status" : "'Active' AS listing_status",
        $hDateCol ? "h.`{$hDateCol}` AS created_at" : "NULL AS created_at",
    ];

    $joins = [];
    $groupBy = [];
    foreach ([$hIdCol, $hNameCol, $hLocCol, $hDescCol, $hImgCol, $hStatusCol, $hDateCol] as $col) {
        if ($col) $groupBy[] = "h.`{$col}`";
    }

    if ($hOwnerCol) {
        $selects[] = "u.full_name AS owner_name, u.email AS owner_email, u.approval_status AS owner_status";
        $joins[]   = "LEFT JOIN users u ON u.user_id = h.`{$hOwnerCol}`";
        $groupBy[] = "u.full_name";
        $groupBy[] = "u.email";
        $groupBy[] = "u.approval_status";
    } else {
        $selects[] = "'Unknown' AS owner_name, '' AS owner_email, '' AS owner_status";
    }

    if ($hUniCol && admin_table_exists($pdo, 'universities')) {
        $uIdCol   = admin_pick_column($pdo, 'universities', ['university_id', 'id']);
        $uNameCol = admin_pick_column($pdo, 'universities', ['university_name', 'name', 'title', 'short_name']);
        if ($uIdCol && $uNameCol) {
            $selects[] = "uni.`{$uNameCol}` AS university_name";
            $joins[]   = "LEFT JOIN universities uni ON uni.`{$uIdCol}` = h.`{$hUniCol}`";
            $groupBy[] = "uni.`{$uNameCol}`";
        } else {
            $selects[] = "NULL AS university_name";
        }
    } else {
        $selects[] = "NULL AS university_name";
    }

    if ($hIdCol && admin_table_exists($pdo, 'rooms')) {
        $rHostelFk = admin_pick_column($pdo, 'rooms', ['hostel_id', 'property_id']);
        $rIdCol    = admin_pick_column($pdo, 'rooms', ['room_id', 'id']);
        $rAvailCol = admin_pick_column($pdo, 'rooms', ['availability_status', 'status', 'is_available', 'available_spaces', 'available_beds']);
        if ($rHostelFk && $rIdCol) {
            $joins[]   = "LEFT JOIN rooms r ON r.`{$rHostelFk}` = h.`{$hIdCol}`";
            $selects[] = "COUNT(DISTINCT r.`{$rIdCol}`) AS total_rooms";
            if ($rAvailCol) {
                $selects[] = "SUM(CASE WHEN LOWER(CAST(r.`{$rAvailCol}` AS CHAR)) IN ('available','1','yes','vacant','open') OR (CAST(r.`{$rAvailCol}` AS SIGNED) > 0 AND LOWER(CAST(r.`{$rAvailCol}` AS CHAR)) NOT IN ('occupied','full','booked','unavailable','0','no')) THEN 1 ELSE 0 END) AS available_rooms";
            } else {
                $selects[] = "COUNT(DISTINCT r.`{$rIdCol}`) AS available_rooms";
            }
        } else {
            $selects[] = "0 AS total_rooms, 0 AS available_rooms";
        }
    } else {
        $selects[] = "0 AS total_rooms, 0 AS available_rooms";
    }

    $where  = [];
    $params = [];
    if ($search !== '') {
        $sParts = [];
        if ($hNameCol) $sParts[] = "h.`{$hNameCol}` LIKE :q";
        if ($hLocCol)  $sParts[] = "h.`{$hLocCol}` LIKE :q";
        if ($hOwnerCol) $sParts[] = "u.full_name LIKE :q";
        if (!empty($sParts)) {
            $where[] = '(' . implode(' OR ', $sParts) . ')';
            $params[':q'] = '%' . $search . '%';
        }
    }
    if ($uniFilter !== '' && $hUniCol) {
        $where[] = "h.`{$hUniCol}` = :uni";
        $params[':uni'] = $uniFilter;
    }

    $sql = "SELECT " . implode(', ', $selects) . " FROM hostels h " . implode(' ', $joins);
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    if (!empty($groupBy)) {
        $sql .= " GROUP BY " . implode(', ', $groupBy);
    }
    $sql .= $hIdCol ? " ORDER BY h.`{$hIdCol}` DESC" : "";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $hostels = $stmt->fetchAll();
    } catch (PDOException $e) {
        $schemaNote = 'Error querying hostels: ' . $e->getMessage();
    }
}

// Inspect rooms for a specific hostel when ?view=ID is active
$inspectedHostel = null;
$inspectedRooms  = [];
if ($inspectId && !empty($hostels)) {
    foreach ($hostels as $item) {
        if ((int)$item['hostel_id'] === $inspectId) {
            $inspectedHostel = $item;
            break;
        }
    }
    if ($inspectedHostel && admin_table_exists($pdo, 'rooms')) {
        $rHostelFk = admin_pick_column($pdo, 'rooms', ['hostel_id', 'property_id']);
        if ($rHostelFk) {
            $stR = $pdo->prepare("SELECT * FROM rooms WHERE `{$rHostelFk}` = :hid");
            $stR->execute([':hid' => $inspectId]);
            $inspectedRooms = $stR->fetchAll();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($inspectedHostel): ?>
<section class="panel-card" style="border-left: 4px solid var(--accent-primary);">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Hostel Details &amp; Rooms: <?= e($inspectedHostel['hostel_name']) ?></h2>
            <p class="panel-desc"><?= e($inspectedHostel['location']) ?> <?= !empty($inspectedHostel['university_name']) ? '· ' . e($inspectedHostel['university_name']) : '' ?></p>
        </div>
        <a href="hostels.php" class="btn btn-outline btn-sm">Close Details</a>
    </div>
    <p style="margin-top:0;color:var(--text-secondary);"><?= e($inspectedHostel['description'] ?: 'No description provided.') ?></p>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Room</th>
                    <th>Type / Capacity</th>
                    <th>Price</th>
                    <th>Availability</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($inspectedRooms)): ?>
                <tr><td colspan="4" class="empty-cell">No rooms configured for this hostel yet.</td></tr>
            <?php else: ?>
                <?php foreach ($inspectedRooms as $rm):
                    $rLabel = $rm['room_number'] ?? $rm['room_name'] ?? $rm['name'] ?? ('Room #' . ($rm['room_id'] ?? $rm['id'] ?? ''));
                    $rType  = $rm['room_type'] ?? $rm['type'] ?? ($rm['capacity'] ?? 'Standard');
                    $rPrice = $rm['price'] ?? $rm['price_per_year'] ?? $rm['amount'] ?? null;
                    $rAvail = $rm['availability_status'] ?? $rm['status'] ?? ($rm['is_available'] ?? 'Recorded');
                ?>
                    <tr>
                        <td class="cell-primary"><?= e($rLabel) ?></td>
                        <td><?= e($rType) ?></td>
                        <td><?= $rPrice !== null ? 'GHS ' . number_format((float)$rPrice, 2) : 'N/A' ?></td>
                        <td><?= admin_status_badge((string)$rAvail) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Registered Hostels (<?= count($hostels) ?>)</h2>
            <p class="panel-desc">Inspect property listings, verify room availability, and enforce listing quality standards</p>
        </div>
    </div>

    <form method="GET" action="hostels.php" class="filter-bar">
        <div class="filter-group filter-grow">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search by hostel name, location, or owner...">
        </div>
        <?php if (!empty($universities)): ?>
        <div class="filter-group">
            <select name="university" class="form-control">
                <option value="">All Universities</option>
                <?php foreach ($universities as $uni): ?>
                    <option value="<?= e($uni['uid']) ?>" <?= (string)$uniFilter === (string)$uni['uid'] ? 'selected' : '' ?>><?= e($uni['uname']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== '' || $uniFilter !== ''): ?>
                <a href="hostels.php" class="btn btn-outline">Reset</a>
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
                    <th>ID</th>
                    <th>Hostel &amp; Description</th>
                    <th>Location / Campus</th>
                    <th>Property Owner</th>
                    <th>Rooms</th>
                    <th>Status</th>
                    <th class="text-right">Oversight</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($hostels)): ?>
                <tr><td colspan="7" class="empty-cell">No hostels matched your search criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($hostels as $h):
                    $desc = trim((string)($h['description'] ?? ''));
                    $shortDesc = mb_strlen($desc) > 95 ? mb_substr($desc, 0, 92) . '...' : $desc;
                    $curSt = (string)($h['listing_status'] ?? 'Active');
                    $isDisabled = in_array(strtolower($curSt), ['disabled', 'inactive', 'flagged', 'rejected', '0'], true);
                ?>
                    <tr>
                        <td class="cell-mono">#<?= (int)$h['hostel_id'] ?></td>
                        <td style="max-width:270px;">
                            <div class="cell-primary"><?= e($h['hostel_name']) ?></div>
                            <div class="cell-secondary"><?= e($shortDesc !== '' ? $shortDesc : 'No description provided.') ?></div>
                        </td>
                        <td>
                            <div class="cell-primary"><?= e($h['location']) ?></div>
                            <?php if (!empty($h['university_name'])): ?>
                                <div class="cell-secondary"><?= e($h['university_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="cell-primary"><?= e($h['owner_name']) ?></div>
                            <?php if (!empty($h['owner_email'])): ?>
                                <div class="cell-secondary"><?= e($h['owner_email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="cell-primary"><?= (int)$h['available_rooms'] ?> Available</div>
                            <div class="cell-secondary">of <?= (int)$h['total_rooms'] ?> Total</div>
                        </td>
                        <td><?= admin_status_badge($curSt) ?></td>
                        <td class="text-right">
                            <div class="action-inline">
                                <a href="hostels.php?view=<?= (int)$h['hostel_id'] ?>" class="btn btn-outline btn-xs">Rooms</a>
                                <?php if ($hasStatusCol): ?>
                                    <form method="POST" action="actions/hostel_actions.php" onsubmit="return confirm('Change listing status for <?= e($h['hostel_name']) ?>?');">
                                        <?= admin_csrf_field() ?>
                                        <input type="hidden" name="action_type" value="toggle_status">
                                        <input type="hidden" name="hostel_id" value="<?= (int)$h['hostel_id'] ?>">
                                        <input type="hidden" name="target_state" value="<?= $isDisabled ? 'Active' : 'Disabled' ?>">
                                        <button type="submit" class="btn <?= $isDisabled ? 'btn-success' : 'btn-ghost' ?> btn-xs">
                                            <?= $isDisabled ? 'Enable' : 'Disable' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="actions/hostel_actions.php" onsubmit="return confirm('Delete hostel <?= e($h['hostel_name']) ?>? Deletion will be blocked if rooms or bookings exist.');">
                                    <?= admin_csrf_field() ?>
                                    <input type="hidden" name="action_type" value="delete_hostel">
                                    <input type="hidden" name="hostel_id" value="<?= (int)$h['hostel_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
