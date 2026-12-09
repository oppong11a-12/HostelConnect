<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'Payment Management';
$pageSubtitle = 'Read-only Paystack sandbox & accommodation transaction audit ledger';

$search       = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));

$payments     = [];
$schemaNote   = '';
$verifiedSum  = 0.0;

if (!admin_table_exists($pdo, 'payments')) {
    $schemaNote = 'The payments table was not found in the active database.';
} else {
    $pIdCol      = admin_pick_column($pdo, 'payments', ['payment_id', 'id']);
    $pRefCol     = admin_pick_column($pdo, 'payments', ['transaction_reference', 'reference', 'payment_reference', 'paystack_reference', 'tx_ref']);
    $pBookingCol = admin_pick_column($pdo, 'payments', ['booking_id']);
    $pUserCol    = admin_pick_column($pdo, 'payments', ['user_id', 'student_id']);
    $pAmountCol  = admin_pick_column($pdo, 'payments', ['amount', 'total_amount', 'payment_amount']);
    $pMethodCol  = admin_pick_column($pdo, 'payments', ['payment_method', 'method', 'channel', 'gateway']);
    $pStatusCol  = admin_pick_column($pdo, 'payments', ['payment_status', 'status', 'state']);
    $pDateCol    = admin_pick_column($pdo, 'payments', ['payment_date', 'paid_at', 'created_at', 'updated_at']);

    $selects = [
        $pIdCol ? "p.`{$pIdCol}` AS payment_id" : "0 AS payment_id",
        $pRefCol ? "p.`{$pRefCol}` AS tx_ref" : "NULL AS tx_ref",
        $pBookingCol ? "p.`{$pBookingCol}` AS booking_id" : "NULL AS booking_id",
        $pAmountCol ? "p.`{$pAmountCol}` AS amount" : "0 AS amount",
        $pMethodCol ? "p.`{$pMethodCol}` AS payment_method" : "'Paystack' AS payment_method",
        $pStatusCol ? "p.`{$pStatusCol}` AS payment_status" : "'Recorded' AS payment_status",
        $pDateCol ? "p.`{$pDateCol}` AS payment_date" : "NULL AS payment_date",
    ];

    $joins = [];
    if ($pUserCol && admin_table_exists($pdo, 'users')) {
        $selects[] = "u.full_name AS payer_name, u.email AS payer_email";
        $joins[]   = "LEFT JOIN users u ON u.user_id = p.`{$pUserCol}`";
    } elseif ($pBookingCol && admin_table_exists($pdo, 'bookings') && admin_table_exists($pdo, 'users')) {
        $bStudentCol = admin_pick_column($pdo, 'bookings', ['student_id', 'user_id']);
        $bIdCol      = admin_pick_column($pdo, 'bookings', ['booking_id', 'id']);
        if ($bStudentCol && $bIdCol) {
            $joins[]   = "LEFT JOIN bookings b ON b.`{$bIdCol}` = p.`{$pBookingCol}`";
            $joins[]   = "LEFT JOIN users u ON u.user_id = b.`{$bStudentCol}`";
            $selects[] = "u.full_name AS payer_name, u.email AS payer_email";
        } else {
            $selects[] = "'Student' AS payer_name, '' AS payer_email";
        }
    } else {
        $selects[] = "'Student' AS payer_name, '' AS payer_email";
    }

    $where  = [];
    $params = [];
    if ($search !== '') {
        $sParts = [];
        if ($pRefCol)     $sParts[] = "p.`{$pRefCol}` LIKE :q";
        if ($pBookingCol) $sParts[] = "CAST(p.`{$pBookingCol}` AS CHAR) LIKE :q";
        if (str_contains(implode(' ', $selects), 'u.full_name')) {
            $sParts[] = "u.full_name LIKE :q";
            $sParts[] = "u.email LIKE :q";
        }
        if (!empty($sParts)) {
            $where[] = '(' . implode(' OR ', $sParts) . ')';
            $params[':q'] = '%' . $search . '%';
        }
    }
    if ($statusFilter !== '' && $pStatusCol) {
        $where[] = "LOWER(p.`{$pStatusCol}`) = LOWER(:st)";
        $params[':st'] = $statusFilter;
    }

    $sql = "SELECT " . implode(', ', $selects) . " FROM payments p " . implode(' ', $joins);
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= $pIdCol ? " ORDER BY p.`{$pIdCol}` DESC" : "";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();

        foreach ($payments as $p) {
            $low = strtolower((string)($p['payment_status'] ?? ''));
            if (in_array($low, ['paid', 'success', 'successful', 'completed', 'approved'], true)) {
                $verifiedSum += (float)$p['amount'];
            }
        }
    } catch (PDOException $e) {
        $schemaNote = 'Error loading payments: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="callout-banner callout-info">
    <div>
        <strong>Paystack Gateway Audit Policy</strong>
        <p>Transactions are displayed in strict read-only mode. Administrators cannot manually mark unverified transactions as successful, and secret API keys are never exposed.</p>
    </div>
    <div class="metric-pill">Verified Volume: <strong>GHS <?= number_format($verifiedSum, 2) ?></strong></div>
</div>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Payment Records (<?= count($payments) ?>)</h2>
            <p class="panel-desc">Track transaction references, associated bookings, payment methods, and statuses</p>
        </div>
    </div>

    <form method="GET" action="payments.php" class="filter-bar">
        <div class="filter-group filter-grow">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search by payment reference, booking ID, or student name...">
        </div>
        <div class="filter-group">
            <select name="status" class="form-control">
                <option value="">All Payment Statuses</option>
                <?php foreach (['Paid', 'Success', 'Pending', 'Failed'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= strcasecmp($statusFilter, $st) === 0 ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="payments.php" class="btn btn-outline">Reset</a>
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
                    <th>Payment Reference</th>
                    <th>Booking</th>
                    <th>Student</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Transaction Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($payments)): ?>
                <tr><td colspan="8" class="empty-cell">No payment records found.</td></tr>
            <?php else: ?>
                <?php foreach ($payments as $p):
                    $tx = !empty($p['tx_ref']) ? $p['tx_ref'] : ('PAY-' . str_pad((string)$p['payment_id'], 6, '0', STR_PAD_LEFT));
                    $bk = !empty($p['booking_id']) ? ('BK-' . str_pad((string)$p['booking_id'], 5, '0', STR_PAD_LEFT)) : 'N/A';
                ?>
                    <tr>
                        <td class="cell-mono">#<?= (int)$p['payment_id'] ?></td>
                        <td class="cell-mono"><?= e($tx) ?></td>
                        <td class="cell-mono"><?= e($bk) ?></td>
                        <td>
                            <div class="cell-primary"><?= e($p['payer_name']) ?></div>
                            <?php if (!empty($p['payer_email'])): ?>
                                <div class="cell-secondary"><?= e($p['payer_email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="cell-primary">GHS <?= number_format((float)$p['amount'], 2) ?></td>
                        <td><?= e($p['payment_method'] ?: 'Paystack') ?></td>
                        <td><?= admin_status_badge($p['payment_status']) ?></td>
                        <td class="cell-secondary"><?= admin_format_date($p['payment_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
