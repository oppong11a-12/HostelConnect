<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'Owner Application Management';
$pageSubtitle = 'Verify landlord applications before granting hostel listing privileges';

$statusTab = trim((string)($_GET['status'] ?? 'All'));
$search    = trim((string)($_GET['q'] ?? ''));

$tabs = ['All', 'Pending', 'Approved', 'Rejected'];
if (!in_array($statusTab, $tabs, true)) {
    $statusTab = 'All';
}

$counts = ['All' => 0, 'Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
try {
    $cRows = $pdo->query("SELECT approval_status, COUNT(*) AS cnt FROM users WHERE role = 'Owner' GROUP BY approval_status")->fetchAll();
    foreach ($cRows as $r) {
        $st = (string)$r['approval_status'];
        $counts['All'] += (int)$r['cnt'];
        if (isset($counts[$st])) {
            $counts[$st] = (int)$r['cnt'];
        }
    }
} catch (PDOException $e) {}

$where  = ["u.role = 'Owner'"];
$params = [];

if ($statusTab !== 'All') {
    $where[] = "u.approval_status = :status";
    $params[':status'] = $statusTab;
}
if ($search !== '') {
    $where[] = "(u.full_name LIKE :q OR u.email LIKE :q OR u.phone_number LIKE :q)";
    $params[':q'] = '%' . $search . '%';
}

$hostelCountExpr = "0 AS hostel_count";
$joinHostels     = "";
if (admin_table_exists($pdo, 'hostels')) {
    $ownerFk = admin_pick_column($pdo, 'hostels', ['owner_id', 'user_id', 'landlord_id']);
    if ($ownerFk) {
        $hostelCountExpr = "COUNT(h.`{$ownerFk}`) AS hostel_count";
        $joinHostels     = "LEFT JOIN hostels h ON h.`{$ownerFk}` = u.user_id";
    }
}

$sql = "
    SELECT u.user_id, u.full_name, u.email, u.phone_number, u.approval_status, u.created_at, {$hostelCountExpr}
    FROM users u
    {$joinHostels}
    WHERE " . implode(' AND ', $where) . "
    GROUP BY u.user_id, u.full_name, u.email, u.phone_number, u.approval_status, u.created_at
    ORDER BY FIELD(u.approval_status, 'Pending', 'Approved', 'Rejected'), u.created_at DESC
";

$applications = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $applications = $stmt->fetchAll();
} catch (PDOException $e) {
    admin_set_flash('danger', 'Unable to load owner applications.');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Hostel Owner Applications</h2>
            <p class="panel-desc">Approved owners access the Owner Dashboard. Pending and Rejected owners are blocked by server-side RBAC.</p>
        </div>
    </div>

    <div class="tabs-bar" role="tablist">
        <?php foreach ($tabs as $t):
            $href = 'owner_applications.php?status=' . urlencode($t) . ($search !== '' ? '&q=' . urlencode($search) : '');
        ?>
            <a href="<?= e($href) ?>" class="tab-item <?= $statusTab === $t ? 'active' : '' ?>">
                <span><?= e($t) ?></span>
                <span class="tab-count"><?= (int)$counts[$t] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="GET" action="owner_applications.php" class="filter-bar">
        <input type="hidden" name="status" value="<?= e($statusTab) ?>">
        <div class="filter-group filter-grow">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search applicant name, email address, or phone number...">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search !== ''): ?>
                <a href="owner_applications.php?status=<?= urlencode($statusTab) ?>" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Applicant Name</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                    <th>Applied On</th>
                    <th>Hostels</th>
                    <th>Status</th>
                    <th class="text-right">Verification Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($applications)): ?>
                <tr><td colspan="8" class="empty-cell">No owner applications matched your current filter.</td></tr>
            <?php else: ?>
                <?php foreach ($applications as $app):
                    $st = (string)$app['approval_status'];
                ?>
                    <tr>
                        <td class="cell-mono">#<?= (int)$app['user_id'] ?></td>
                        <td class="cell-primary"><?= e($app['full_name']) ?></td>
                        <td><?= e($app['email']) ?></td>
                        <td><?= e($app['phone_number'] ?: 'Not provided') ?></td>
                        <td class="cell-secondary"><?= admin_format_date($app['created_at']) ?></td>
                        <td><?= (int)$app['hostel_count'] ?></td>
                        <td><?= admin_status_badge($st) ?></td>
                        <td class="text-right">
                            <div class="action-inline">
                                <?php if (strcasecmp($st, 'Approved') !== 0): ?>
                                    <form method="POST" action="actions/approve_owner.php" onsubmit="return confirm('Approve Owner application for <?= e($app['full_name']) ?>?');">
                                        <?= admin_csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int)$app['user_id'] ?>">
                                        <input type="hidden" name="redirect_to" value="owner_applications.php">
                                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (strcasecmp($st, 'Rejected') !== 0): ?>
                                    <form method="POST" action="actions/reject_owner.php" onsubmit="return confirm('Reject Owner application for <?= e($app['full_name']) ?>?');">
                                        <?= admin_csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int)$app['user_id'] ?>">
                                        <input type="hidden" name="redirect_to" value="owner_applications.php">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                <?php endif; ?>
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
