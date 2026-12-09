<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle    = 'User Management';
$pageSubtitle = 'Manage registered Students, Hostel Owners, and Administrators safely';

$search       = trim((string)($_GET['q'] ?? ''));
$roleFilter   = trim((string)($_GET['role'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$inspectId    = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);

$validRoles    = ['Student', 'Owner', 'Admin'];
$validStatuses = ['Pending', 'Approved', 'Rejected'];

if (!in_array($roleFilter, $validRoles, true)) $roleFilter = '';
if (!in_array($statusFilter, $validStatuses, true)) $statusFilter = '';

// Optional Individual User Profile Drawer/Panel
$inspectedUser = null;
if ($inspectId && $inspectId > 0) {
    $stInsp = $pdo->prepare("SELECT user_id, full_name, email, phone_number, role, approval_status, created_at FROM users WHERE user_id = :id LIMIT 1");
    $stInsp->execute([':id' => $inspectId]);
    $inspectedUser = $stInsp->fetch() ?: null;
}

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(full_name LIKE :q OR email LIKE :q OR phone_number LIKE :q)";
    $params[':q'] = '%' . $search . '%';
}
if ($roleFilter !== '') {
    $where[] = "role = :role";
    $params[':role'] = $roleFilter;
}
if ($statusFilter !== '') {
    $where[] = "approval_status = :status";
    $params[':status'] = $statusFilter;
}

$sql = "SELECT user_id, full_name, email, phone_number, role, approval_status, created_at FROM users";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY created_at DESC, user_id DESC";

$users = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    admin_set_flash('danger', 'Error loading users.');
}

$roleCounts = ['All' => 0, 'Student' => 0, 'Owner' => 0, 'Admin' => 0];
try {
    foreach ($pdo->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role")->fetchAll() as $rc) {
        $roleCounts['All'] += (int)$rc['cnt'];
        if (isset($roleCounts[$rc['role']])) {
            $roleCounts[$rc['role']] = (int)$rc['cnt'];
        }
    }
} catch (PDOException $e) {}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($inspectedUser): ?>
<section class="panel-card" style="border-left: 4px solid var(--accent-primary);">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">User Account Profile: <?= e($inspectedUser['full_name']) ?> (#<?= (int)$inspectedUser['user_id'] ?>)</h2>
            <p class="panel-desc">Password credentials are never exposed in administrative views</p>
        </div>
        <a href="users.php" class="btn btn-outline btn-sm">Close Profile</a>
    </div>
    <div class="summary-strip">
        <div class="summary-item"><span class="summary-label">Full Name</span><span class="summary-val" style="font-size:15px;"><?= e($inspectedUser['full_name']) ?></span></div>
        <div class="summary-item"><span class="summary-label">Email</span><span class="summary-val" style="font-size:15px;"><?= e($inspectedUser['email']) ?></span></div>
        <div class="summary-item"><span class="summary-label">Phone Number</span><span class="summary-val" style="font-size:15px;"><?= e($inspectedUser['phone_number'] ?: 'N/A') ?></span></div>
        <div class="summary-item"><span class="summary-label">Role &amp; Status</span><span class="summary-val" style="font-size:15px;"><?= e($inspectedUser['role']) ?> · <?= e($inspectedUser['approval_status']) ?></span></div>
        <div class="summary-item"><span class="summary-label">Registered Date</span><span class="summary-val" style="font-size:14px;"><?= admin_format_date($inspectedUser['created_at']) ?></span></div>
    </div>
</section>
<?php endif; ?>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">All Registered Users (<?= count($users) ?>)</h2>
            <p class="panel-desc">Filter by role or approval status, inspect profiles, and perform safe account governance</p>
        </div>
        <div class="pill-stats">
            <a href="users.php" class="stat-chip">All: <strong><?= $roleCounts['All'] ?></strong></a>
            <a href="users.php?role=Student" class="stat-chip">Students: <strong><?= $roleCounts['Student'] ?></strong></a>
            <a href="users.php?role=Owner" class="stat-chip">Owners: <strong><?= $roleCounts['Owner'] ?></strong></a>
            <a href="users.php?role=Admin" class="stat-chip">Admins: <strong><?= $roleCounts['Admin'] ?></strong></a>
        </div>
    </div>

    <form method="GET" action="users.php" class="filter-bar">
        <div class="filter-group filter-grow">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search by name, email, or phone number...">
        </div>
        <div class="filter-group">
            <select name="role" class="form-control">
                <option value="">All Roles</option>
                <?php foreach ($validRoles as $r): ?>
                    <option value="<?= e($r) ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <select name="status" class="form-control">
                <option value="">All Account Statuses</option>
                <?php foreach ($validStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search !== '' || $roleFilter !== '' || $statusFilter !== ''): ?>
                <a href="users.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" class="empty-cell">No users matched your filter criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u):
                    $isSelf = ((int)$u['user_id'] === (int)$currentAdmin['user_id']);
                ?>
                    <tr>
                        <td class="cell-mono">#<?= (int)$u['user_id'] ?></td>
                        <td class="cell-primary"><?= e($u['full_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['phone_number'] ?: '—') ?></td>
                        <td><span class="role-pill role-<?= strtolower(e($u['role'])) ?>"><?= e($u['role']) ?></span></td>
                        <td><?= admin_status_badge($u['approval_status']) ?></td>
                        <td class="cell-secondary"><?= admin_format_date($u['created_at']) ?></td>
                        <td class="text-right">
                            <div class="action-inline">
                                <a href="users.php?view=<?= (int)$u['user_id'] ?>" class="btn btn-outline btn-xs">View</a>
                                <?php if ($isSelf): ?>
                                    <a href="profile.php" class="btn btn-ghost btn-xs">You</a>
                                <?php else: ?>
                                    <?php if (strcasecmp((string)$u['role'], 'Owner') === 0): ?>
                                        <a href="owner_applications.php?q=<?= urlencode((string)$u['email']) ?>" class="btn btn-ghost btn-xs">Review</a>
                                    <?php endif; ?>
                                    <?php if (strcasecmp((string)$u['role'], 'Admin') !== 0): ?>
                                        <form method="POST" action="actions/user_actions.php" onsubmit="return confirm('Permanently delete user <?= e($u['full_name']) ?>? Accounts with active hostels or bookings cannot be deleted.');">
                                            <?= admin_csrf_field() ?>
                                            <input type="hidden" name="action_type" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    <?php endif; ?>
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
