<?php
$navItems = [
    ['file' => 'dashboard.php',          'label' => 'Dashboard',          'icon' => 'grid'],
    ['file' => 'owner_applications.php', 'label' => 'Owner Applications', 'icon' => 'shield', 'badge' => $pendingOwnersCount],
    ['file' => 'users.php',              'label' => 'User Management',    'icon' => 'users'],
    ['file' => 'hostels.php',            'label' => 'Hostels & Rooms',    'icon' => 'building'],
    ['file' => 'bookings.php',           'label' => 'Bookings',           'icon' => 'calendar'],
    ['file' => 'payments.php',           'label' => 'Payments',           'icon' => 'credit-card'],
    ['file' => 'profile.php',            'label' => 'Profile & Security', 'icon' => 'lock'],
];

function admin_nav_icon(string $name): string {
    switch ($name) {
        case 'grid':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>';
        case 'shield':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>';
        case 'users':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        case 'building':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>';
        case 'calendar':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
        case 'credit-card':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>';
        case 'lock':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
        default:
            return '';
    }
}
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Primary Sidebar Navigation">
    <div class="sidebar-brand">
        <div class="brand-logo">HC</div>
        <div class="brand-text">
            <span class="brand-title">HostelConnect</span>
            <span class="brand-subtitle">Admin Control Panel</span>
        </div>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close navigation">&times;</button>
    </div>

    <div class="sidebar-section-label">PLATFORM GOVERNANCE</div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): 
            $isActive = ($currentPage === $item['file']);
        ?>
            <a href="<?= e($item['file']) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                <span class="nav-icon"><?= admin_nav_icon($item['icon']) ?></span>
                <span class="nav-label"><?= e($item['label']) ?></span>
                <?php if (!empty($item['badge']) && (int)$item['badge'] > 0): ?>
                    <span class="nav-badge"><?= (int)$item['badge'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="../../index.php" class="nav-link nav-link-muted" target="_blank" rel="noopener">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </span>
            <span class="nav-label">View Public Portal</span>
        </a>
        <a href="profile.php?action=logout" class="nav-link nav-link-danger" onclick="return confirm('Sign out of HostelConnect Admin?');">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            <span class="nav-label">Secure Logout</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
