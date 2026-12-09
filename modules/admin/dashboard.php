<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'System Overview';
$pageSubtitle = 'Real-time analytics, owner approval queue, and multi-university booking activity';

$stats = [
    'total_users'        => 0,
    'total_students'     => 0,
    'total_owners'       => 0,
    'approved_owners'    => 0,
    'pending_owners'     => 0,
    'rejected_owners'    => 0,
    'total_hostels'      => 0,
    'total_rooms'        => 0,
    'total_bookings'     => 0,
    'total_payments'     => 0,
    'successful_payments'=> 0,
    'pending_payments'   => 0,
    'verified_revenue'   => 0.0,
];

try {
    $uRow = $pdo->query("
        SELECT
            COUNT(*) AS total_users,
            SUM(CASE WHEN role = 'Student' THEN 1 ELSE 0 END) AS total_students,
            SUM(CASE WHEN role = 'Owner' THEN 1 ELSE 0 END) AS total_owners,
            SUM(CASE WHEN role = 'Owner' AND approval_status = 'Approved' THEN 1 ELSE 0 END) AS approved_owners,
            SUM(CASE WHEN role = 'Owner' AND approval_status = 'Pending' THEN 1 ELSE 0 END) AS pending_owners,
            SUM(CASE WHEN role = 'Owner' AND approval_status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_owners
        FROM users
    ")->fetch();

    if ($uRow) {
        $stats['total_users']     = (int)$uRow['total_users'];
        $stats['total_students']  = (int)$uRow['total_students'];
        $stats['total_owners']    = (int)$uRow['total_owners'];
        $stats['approved_owners'] = (int)$uRow['approved_owners'];
        $stats['pending_owners']  = (int)$uRow['pending_owners'];
        $stats['rejected_owners'] = (int)$uRow['rejected_owners'];
    }

    if (admin_table_exists($pdo, 'hostels')) {
        $stats['total_hostels'] = (int)$pdo->query("SELECT COUNT(*) FROM hostels")->fetchColumn();
    }
    if (admin_table_exists($pdo, 'rooms')) {
        $stats['total_rooms'] = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    }
    if (admin_table_exists($pdo, 'bookings')) {
        $stats['total_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    }
    if (admin_table_exists($pdo, 'payments')) {
        $stats['total_payments'] = (int)$pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
        $pStatusCol = admin_pick_column($pdo, 'payments', ['payment_status', 'status', 'state']);
        $pAmountCol = admin_pick_column($pdo, 'payments', ['amount', 'total_amount', 'payment_amount']);

        if ($pStatusCol) {
            $pAgg = $pdo->query("
                SELECT
                    SUM(CASE WHEN LOWER(`{$pStatusCol}`) IN ('paid','success','successful','completed','approved') THEN 1 ELSE 0 END) AS succ_cnt,
                    SUM(CASE WHEN LOWER(`{$pStatusCol}`) IN ('pending','processing','awaiting') THEN 1 ELSE 0 END) AS pend_cnt
                FROM payments
            ")->fetch();
            $stats['successful_payments'] = (int)($pAgg['succ_cnt'] ?? 0);
            $stats['pending_payments']    = (int)($pAgg['pend_cnt'] ?? 0);
        }

        if ($pAmountCol) {
            if ($pStatusCol) {
                $revSql = "SELECT COALESCE(SUM(`{$pAmountCol}`), 0) FROM payments WHERE LOWER(`{$pStatusCol}`) IN ('paid','success','successful','completed','approved')";
            } else {
                $revSql = "SELECT COALESCE(SUM(`{$pAmountCol}`), 0) FROM payments";
            }
            $stats['verified_revenue'] = (float)$pdo->query($revSql)->fetchColumn();
        }
    }
} catch (PDOException $e) {
    admin_set_flash('warning', 'Some statistics could not be calculated.');
}

// Recent User Registrations
$recentUsers = $pdo->query("SELECT user_id, full_name, email, role, approval_status, created_at FROM users ORDER BY created_at DESC, user_id DESC LIMIT 5")->fetchAll();

// Recent Owner Applications
$recentOwners = $pdo->query("SELECT user_id, full_name, email, phone_number, approval_status, created_at FROM users WHERE role = 'Owner' ORDER BY FIELD(approval_status,'Pending','Approved','Rejected'), created_at DESC LIMIT 5")->fetchAll();

// Recent Hostels
$recentHostels = [];
if (admin_table_exists($pdo, 'hostels')) {
    $hIdCol    = admin_pick_column($pdo, 'hostels', ['hostel_id', 'id']);
    $hNameCol  = admin_pick_column($pdo, 'hostels', ['hostel_name', 'name', 'title']);
    $hLocCol   = admin_pick_column($pdo, 'hostels', ['location', 'address', 'town', 'city']);
    $hOwnerCol = admin_pick_column($pdo, 'hostels', ['owner_id', 'user_id', 'landlord_id']);
    $hDateCol  = admin_pick_column($pdo, 'hostels', ['created_at', 'date_added']);

    $sel = [
        $hIdCol ? "h.`{$hIdCol}` AS hostel_id" : "0 AS hostel_id",
        $hNameCol ? "h.`{$hNameCol}` AS hostel_name" : "'Hostel' AS hostel_name",
        $hLocCol ? "h.`{$hLocCol}` AS location" : "'N/A' AS location",
        $hDateCol ? "h.`{$hDateCol}` AS created_at" : "NULL AS created_at",
    ];
    $join = "";
    if ($hOwnerCol) {
        $sel[] = "u.full_name AS owner_name";
        $join  = "LEFT JOIN users u ON u.user_id = h.`{$hOwnerCol}`";
    } else {
        $sel[] = "'Owner' AS owner_name";
    }
    $orderBy = $hIdCol ? "ORDER BY h.`{$hIdCol}` DESC" : "";
    try {
        $recentHostels = $pdo->query("SELECT " . implode(', ', $sel) . " FROM hostels h {$join} {$orderBy} LIMIT 5")->fetchAll();
    } catch (PDOException $e) {}
}

// Recent Bookings
$recentBookings = [];
if (admin_table_exists($pdo, 'bookings')) {
    $bIdCol      = admin_pick_column($pdo, 'bookings', ['booking_id', 'id']);
    $bRefCol     = admin_pick_column($pdo, 'bookings', ['booking_reference', 'reference', 'booking_code']);
    $bStudentCol = admin_pick_column($pdo, 'bookings', ['student_id', 'user_id']);
    $bStatusCol  = admin_pick_column($pdo, 'bookings', ['booking_status', 'status', 'state']);
    $bDateCol    = admin_pick_column($pdo, 'bookings', ['booking_date', 'created_at']);

    $sel = [
        $bIdCol ? "b.`{$bIdCol}` AS booking_id" : "0 AS booking_id",
        $bRefCol ? "b.`{$bRefCol}` AS booking_ref" : "NULL AS booking_ref",
        $bStatusCol ? "b.`{$bStatusCol}` AS booking_status" : "'Recorded' AS booking_status",
        $bDateCol ? "b.`{$bDateCol}` AS booking_date" : "NULL AS booking_date",
    ];
    $join = "";
    if ($bStudentCol) {
        $sel[] = "u.full_name AS student_name";
        $join  = "LEFT JOIN users u ON u.user_id = b.`{$bStudentCol}`";
    } else {
        $sel[] = "'Student' AS student_name";
    }
    $orderBy = $bIdCol ? "ORDER BY b.`{$bIdCol}` DESC" : "";
    try {
        $recentBookings = $pdo->query("SELECT " . implode(', ', $sel) . " FROM bookings b {$join} {$orderBy} LIMIT 5")->fetchAll();
    } catch (PDOException $e) {}
}

// Recent Payments
$recentPayments = [];
if (admin_table_exists($pdo, 'payments')) {
    $pIdCol     = admin_pick_column($pdo, 'payments', ['payment_id', 'id']);
    $pRefCol    = admin_pick_column($pdo, 'payments', ['transaction_reference', 'reference', 'payment_reference', 'paystack_reference']);
    $pAmountCol = admin_pick_column($pdo, 'payments', ['amount', 'total_amount', 'payment_amount']);
    $pStatusCol = admin_pick_column($pdo, 'payments', ['payment_status', 'status', 'state']);
    $pDateCol   = admin_pick_column($pdo, 'payments', ['payment_date', 'paid_at', 'created_at']);

    $sel = [
        $pIdCol ? "p.`{$pIdCol}` AS payment_id" : "0 AS payment_id",
        $pRefCol ? "p.`{$pRefCol}` AS tx_ref" : "NULL AS tx_ref",
        $pAmountCol ? "p.`{$pAmountCol}` AS amount" : "0 AS amount",
        $pStatusCol ? "p.`{$pStatusCol}` AS payment_status" : "'Recorded' AS payment_status",
        $pDateCol ? "p.`{$pDateCol}` AS payment_date" : "NULL AS payment_date",
    ];
    $orderBy = $pIdCol ? "ORDER BY p.`{$pIdCol}` DESC" : "";
    try {
        $recentPayments = $pdo->query("SELECT " . implode(', ', $sel) . " FROM payments p {$orderBy} LIMIT 5")->fetchAll();
    } catch (PDOException $e) {}
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($stats['pending_owners'] > 0): ?>
<div class="callout-banner callout-warning">
    <div>
        <strong>Verification Queue Alert: <?= $stats['pending_owners'] ?> Pending Owner Application<?= $stats['pending_owners'] > 1 ? 's' : '' ?></strong>
        <p>Hostel owners with Pending status cannot publish properties or rooms until reviewed and approved.</p>
    </div>
    <a href="owner_applications.php?status=Pending" class="btn btn-primary">Review Applications &rarr;</a>
</div>
<?php endif; ?>

<!-- 12 Core Statistics Cards -->
<section class="kpi-grid" aria-label="Platform Statistics">
    <div class="kpi-card">
        <div class="kpi-label">Total Registered Users</div>
        <div class="kpi-value"><?= number_format($stats['total_users']) ?></div>
        <div class="kpi-meta">All roles combined</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Students</div>
        <div class="kpi-value"><?= number_format($stats['total_students']) ?></div>
        <div class="kpi-meta">Auto-approved student accounts</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Hostel Owners</div>
        <div class="kpi-value"><?= number_format($stats['total_owners']) ?></div>
        <div class="kpi-meta">Registered property landlords</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Approved Owners</div>
        <div class="kpi-value text-success"><?= number_format($stats['approved_owners']) ?></div>
        <div class="kpi-meta">Active listing privileges</div>
    </div>
    <div class="kpi-card kpi-highlight">
        <div class="kpi-label">Pending Owner Applications</div>
        <div class="kpi-value text-warning"><?= number_format($stats['pending_owners']) ?></div>
        <div class="kpi-meta"><a href="owner_applications.php?status=Pending">Open approval queue &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Rejected Owner Applications</div>
        <div class="kpi-value text-danger"><?= number_format($stats['rejected_owners']) ?></div>
        <div class="kpi-meta">Access restricted</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Hostels</div>
        <div class="kpi-value"><?= number_format($stats['total_hostels']) ?></div>
        <div class="kpi-meta"><a href="hostels.php">Inspect hostel directory &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Rooms</div>
        <div class="kpi-value"><?= number_format($stats['total_rooms']) ?></div>
        <div class="kpi-meta">Configured room units</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Bookings</div>
        <div class="kpi-value"><?= number_format($stats['total_bookings']) ?></div>
        <div class="kpi-meta"><a href="bookings.php">View reservation monitor &rarr;</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Payments</div>
        <div class="kpi-value"><?= number_format($stats['total_payments']) ?></div>
        <div class="kpi-meta">Volume: GHS <?= number_format($stats['verified_revenue'], 2) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Successful Payments</div>
        <div class="kpi-value text-success"><?= number_format($stats['successful_payments']) ?></div>
        <div class="kpi-meta">Verified Paystack settlements</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pending Payments</div>
        <div class="kpi-value text-warning"><?= number_format($stats['pending_payments']) ?></div>
        <div class="kpi-meta"><a href="payments.php?status=Pending">Audit pending ledger &rarr;</a></div>
    </div>
</section>

<!-- Visual Distribution Bars (Zero external JS dependencies, InfinityFree safe) -->
<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Platform Distribution &amp; Verification Health</h2>
            <p class="panel-desc">Real-time proportional breakdown of user roles and owner approval statuses</p>
        </div>
    </div>
    <div class="charts-grid">
        <div class="chart-box">
            <h3>User Role Distribution</h3>
            <?php
                $uTotal = max(1, $stats['total_users']);
                $stuPct = round(($stats['total_students'] / $uTotal) * 100, 1);
                $ownPct = round(($stats['total_owners'] / $uTotal) * 100, 1);
                $admCnt = max(0, $stats['total_users'] - $stats['total_students'] - $stats['total_owners']);
                $admPct = round(($admCnt / $uTotal) * 100, 1);
            ?>
            <div class="bar-row">
                <div class="bar-label"><span>Students (<?= $stats['total_students'] ?>)</span><span><?= $stuPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-blue" style="width: <?= $stuPct ?>%"></div></div>
            </div>
            <div class="bar-row">
                <div class="bar-label"><span>Hostel Owners (<?= $stats['total_owners'] ?>)</span><span><?= $ownPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-indigo" style="width: <?= $ownPct ?>%"></div></div>
            </div>
            <div class="bar-row">
                <div class="bar-label"><span>Administrators (<?= $admCnt ?>)</span><span><?= $admPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-slate" style="width: <?= $admPct ?>%"></div></div>
            </div>
        </div>

        <div class="chart-box">
            <h3>Owner Approval Breakdown</h3>
            <?php
                $oTotal = max(1, $stats['total_owners']);
                $appPct = round(($stats['approved_owners'] / $oTotal) * 100, 1);
                $penPct = round(($stats['pending_owners'] / $oTotal) * 100, 1);
                $rejPct = round(($stats['rejected_owners'] / $oTotal) * 100, 1);
            ?>
            <div class="bar-row">
                <div class="bar-label"><span>Approved Owners (<?= $stats['approved_owners'] ?>)</span><span><?= $appPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-green" style="width: <?= $appPct ?>%"></div></div>
            </div>
            <div class="bar-row">
                <div class="bar-label"><span>Pending Review (<?= $stats['pending_owners'] ?>)</span><span><?= $penPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-amber" style="width: <?= $penPct ?>%"></div></div>
            </div>
            <div class="bar-row">
                <div class="bar-label"><span>Rejected Applications (<?= $stats['rejected_owners'] ?>)</span><span><?= $rejPct ?>%</span></div>
                <div class="bar-track"><div class="bar-fill fill-red" style="width: <?= $rejPct ?>%"></div></div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Owner Applications & Recent User Registrations -->
<div class="dashboard-split">
    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Recent Owner Applications</h2>
                <p class="panel-desc">Pending applications appear first for immediate action</p>
            </div>
            <a href="owner_applications.php" class="btn btn-outline btn-sm">Manage Queue</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Owner</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th class="text-right">Quick Decision</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recentOwners)): ?>
                    <tr><td colspan="4" class="empty-cell">No owner applications found.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentOwners as $ro): ?>
                        <tr>
                            <td>
                                <div class="cell-primary"><?= e($ro['full_name']) ?></div>
                                <div class="cell-secondary"><?= admin_format_date($ro['created_at']) ?></div>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($ro['email']) ?></div>
                                <div class="cell-secondary"><?= e($ro['phone_number'] ?: 'No phone') ?></div>
                            </td>
                            <td><?= admin_status_badge($ro['approval_status']) ?></td>
                            <td class="text-right">
                                <?php if (strcasecmp((string)$ro['approval_status'], 'Pending') === 0): ?>
                                    <div class="action-inline">
                                        <form method="POST" action="actions/approve_owner.php" onsubmit="return confirm('Approve <?= e($ro['full_name']) ?>?');">
                                            <?= admin_csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int)$ro['user_id'] ?>">
                                            <input type="hidden" name="redirect_to" value="dashboard.php">
                                            <button type="submit" class="btn btn-success btn-xs">Approve</button>
                                        </form>
                                        <form method="POST" action="actions/reject_owner.php" onsubmit="return confirm('Reject <?= e($ro['full_name']) ?>?');">
                                            <?= admin_csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int)$ro['user_id'] ?>">
                                            <input type="hidden" name="redirect_to" value="dashboard.php">
                                            <button type="submit" class="btn btn-danger btn-xs">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <a href="owner_applications.php" class="btn btn-ghost btn-xs">Review</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Recent User Registrations</h2>
                <p class="panel-desc">Latest accounts across AAMUSTED, KNUST &amp; KTU</p>
            </div>
            <a href="users.php" class="btn btn-outline btn-sm">All Users</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recentUsers)): ?>
                    <tr><td colspan="4" class="empty-cell">No users registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentUsers as $ru): ?>
                        <tr>
                            <td>
                                <div class="cell-primary"><?= e($ru['full_name']) ?></div>
                                <div class="cell-secondary"><?= e($ru['email']) ?></div>
                            </td>
                            <td><span class="role-pill role-<?= strtolower(e($ru['role'])) ?>"><?= e($ru['role']) ?></span></td>
                            <td><?= admin_status_badge($ru['approval_status']) ?></td>
                            <td class="cell-secondary"><?= admin_format_date($ru['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- 3-Column Recent Hostels, Bookings & Payments -->
<div class="triple-grid">
    <section class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Recent Hostels</h2>
            <a href="hostels.php" class="btn btn-ghost btn-xs">All &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Hostel</th><th>Owner</th></tr></thead>
                <tbody>
                <?php if (empty($recentHostels)): ?>
                    <tr><td colspan="2" class="empty-cell">No hostels listed.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentHostels as $rh): ?>
                        <tr>
                            <td>
                                <div class="cell-primary"><?= e($rh['hostel_name']) ?></div>
                                <div class="cell-secondary"><?= e($rh['location']) ?></div>
                            </td>
                            <td class="cell-secondary"><?= e($rh['owner_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Recent Bookings</h2>
            <a href="bookings.php" class="btn btn-ghost btn-xs">All &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Booking</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($recentBookings)): ?>
                    <tr><td colspan="2" class="empty-cell">No bookings yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentBookings as $rb):
                        $ref = !empty($rb['booking_ref']) ? $rb['booking_ref'] : ('BK-' . str_pad((string)$rb['booking_id'], 5, '0', STR_PAD_LEFT));
                    ?>
                        <tr>
                            <td>
                                <div class="cell-primary"><?= e($rb['student_name']) ?></div>
                                <div class="cell-secondary cell-mono"><?= e($ref) ?></div>
                            </td>
                            <td><?= admin_status_badge($rb['booking_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Recent Payments</h2>
            <a href="payments.php" class="btn btn-ghost btn-xs">All &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Amount &amp; Ref</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($recentPayments)): ?>
                    <tr><td colspan="2" class="empty-cell">No payments recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentPayments as $rp):
                        $tx = !empty($rp['tx_ref']) ? $rp['tx_ref'] : ('PAY-' . str_pad((string)$rp['payment_id'], 5, '0', STR_PAD_LEFT));
                    ?>
                        <tr>
                            <td>
                                <div class="cell-primary">GHS <?= number_format((float)$rp['amount'], 2) ?></div>
                                <div class="cell-secondary cell-mono"><?= e($tx) ?></div>
                            </td>
                            <td><?= admin_status_badge($rp['payment_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
