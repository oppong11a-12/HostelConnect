<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ../../index.php');
    exit;
}

$pageTitle    = 'Admin Profile & Security';
$pageSubtitle = 'Manage your administrator identity, credentials, and session security';

require_once __DIR__ . '/includes/header.php';
?>

<div class="profile-grid">
    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Administrator Details</h2>
                <p class="panel-desc">Update your personal contact information</p>
            </div>
            <span class="role-pill role-admin"><?= e($currentAdmin['role']) ?></span>
        </div>

        <form method="POST" action="actions/update_profile.php" class="stacked-form">
            <?= admin_csrf_field() ?>

            <div class="form-field">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($currentAdmin['full_name']) ?>" required>
            </div>

            <div class="form-field">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($currentAdmin['email']) ?>" required>
            </div>

            <div class="form-field">
                <label for="phone_number">Phone Number</label>
                <input type="text" id="phone_number" name="phone_number" class="form-control" value="<?= e($currentAdmin['phone_number']) ?>" placeholder="+233 ...">
            </div>

            <div class="form-meta-row">
                <span>Account ID: <strong>#<?= (int)$currentAdmin['user_id'] ?></strong></span>
                <span>Created: <strong><?= admin_format_date($currentAdmin['created_at']) ?></strong></span>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </div>
        </form>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Change Password</h2>
                <p class="panel-desc">Secured with PHP password_verify() &amp; password_hash()</p>
            </div>
        </div>

        <form method="POST" action="actions/change_password.php" class="stacked-form">
            <?= admin_csrf_field() ?>

            <div class="form-field">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
            </div>

            <div class="form-field">
                <label for="new_password">New Password (min 8 characters)</label>
                <input type="password" id="new_password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password">
            </div>

            <div class="form-field">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password">
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Change Password</button>
            </div>
        </form>

        <hr class="divider">

        <div class="security-checklist">
            <h3>Active Security Posture</h3>
            <ul>
                <li><strong>403 Forbidden Guard:</strong> Non-admin users receive an HTTP 403 response on direct URL access.</li>
                <li><strong>CSRF Validation:</strong> Cryptographic token verification on all POST endpoints.</li>
                <li><strong>PDO Prepared Statements:</strong> Zero unparameterized SQL queries.</li>
                <li><strong>XSS Escaping:</strong> All rendered output sanitized via <code>htmlspecialchars()</code>.</li>
            </ul>
            <a href="profile.php?action=logout" class="btn btn-danger" onclick="return confirm('Sign out of HostelConnect Admin?');">Secure Logout</a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
