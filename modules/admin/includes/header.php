<?php
$pageTitle    = $pageTitle ?? 'Admin Dashboard';
$pageSubtitle = $pageSubtitle ?? 'Connecting Students to Their Ideal Accommodation';
$flash        = admin_get_flash();
$initials     = strtoupper(substr(trim((string)($currentAdmin['full_name'] ?? 'AD')), 0, 2));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · HostelConnect Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body class="admin-body">

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">

        <header class="admin-topbar">

            <div class="topbar-left">

                <button type="button"
                        class="mobile-menu-btn"
                        id="mobileMenuBtn"
                        aria-label="Toggle Menu">

                    <svg viewBox="0 0 24 24"
                         width="22"
                         height="22"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2">

                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>

                    </svg>

                </button>

                <div>
                    <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
                    <p class="topbar-subtitle"><?= e($pageSubtitle) ?></p>
                </div>

            </div>

            <div class="topbar-right">

                <span class="env-pill">AAMUSTED · KNUST · KTU</span>

                <a href="profile.php"
                   class="admin-profile-chip"
                   title="Administrator Profile">

                    <span class="avatar-circle"><?= e($initials) ?></span>

                    <div class="chip-info">
                        <span class="chip-name">
                            <?= e($currentAdmin['full_name'] ?? 'Administrator') ?>
                        </span>

                        <span class="chip-role">Administrator</span>
                    </div>

                </a>

            </div>

        </header>

        <main class="admin-content">

            <?php if ($flash): ?>

                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">

                    <span><?= e($flash['message']) ?></span>

                    <button type="button"
                            class="alert-close"
                            onclick="this.parentElement.remove()"
                            aria-label="Close">
                        &times;
                    </button>

                </div>

            <?php endif; ?>