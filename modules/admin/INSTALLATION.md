# HostelConnect Admin Control Center — Installation & Integration Guide

## 1. Extracting the ZIP Archive

Upload `HostelConnect_Admin_Module.zip` into `htdocs/modules/` on InfinityFree (or extract locally and upload via FTP).

Extracting inside `htdocs/modules/` creates:

```text
htdocs/modules/admin/
├── dashboard.php
├── users.php
├── owner_applications.php
├── hostels.php
├── bookings.php
├── payments.php
├── profile.php
├── includes/
│   ├── bootstrap.php
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── actions/
│   ├── approve_owner.php
│   ├── reject_owner.php
│   ├── update_profile.php
│   ├── change_password.php
│   ├── user_actions.php
│   └── hostel_actions.php
├── assets/
│   ├── css/admin.css
│   └── js/admin.js
├── README.md
└── INSTALLATION.md
```

---

## 2. Integration Outside `modules/admin/`

### A. Login Routing (`modules/authentication/login.php`)
After verifying password credentials against `users`, route users by `role` and `approval_status`:

```php
$_SESSION['user_id']         = $user['user_id'];
$_SESSION['full_name']       = $user['full_name'];
$_SESSION['role']            = $user['role'];
$_SESSION['approval_status'] = $user['approval_status'];

if ($user['role'] === 'Admin') {
    header('Location: ../admin/dashboard.php');
    exit;
} elseif ($user['role'] === 'Owner') {
    if ($user['approval_status'] === 'Approved') {
        header('Location: ../owner/dashboard.php');
    } elseif ($user['approval_status'] === 'Pending') {
        header('Location: ../authentication/login.php?msg=pending_approval');
    } else {
        header('Location: ../authentication/login.php?msg=application_rejected');
    }
    exit;
} else {
    header('Location: ../student/dashboard.php');
    exit;
}
```

### B. Server-Side Guard on Every Owner Route (`modules/owner/*.php`)
To guarantee Pending or Rejected owners cannot bypass login by visiting Owner URLs directly, add this check at the top of your Owner bootstrap/guard:

```php
$stmt = $pdo->prepare("SELECT role, approval_status FROM users WHERE user_id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['user_id'] ?? 0]);
$ownerRow = $stmt->fetch();

if (!$ownerRow || $ownerRow['role'] !== 'Owner' || $ownerRow['approval_status'] !== 'Approved') {
    http_response_code(403);
    exit('Access Denied: Your Hostel Owner account is pending administrator approval or has been rejected.');
}
```

---

## 3. Optional SQL Helper

No destructive migrations are needed. To promote an existing account to `Admin`:

```sql
UPDATE `users`
SET `role` = 'Admin', `approval_status` = 'Approved'
WHERE `email` = 'your-admin-email@example.com'
LIMIT 1;
```
