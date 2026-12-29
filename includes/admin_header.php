<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

$currentUser = current_user();
if ($currentUser === null) {
    exit;
}

$adminTitle = $pageTitle ?? t('nav.management');
$topbarTitle = $topbarTitle ?? $adminTitle;
$activeNav = $activeNav ?? '';
$flashItems = flashes();
$initial = mb_strtoupper(mb_substr((string) $currentUser['username'], 0, 1, 'UTF-8'), 'UTF-8');
$roleLabel = user_role_label((string) $currentUser['role']);
?><!doctype html>
<html lang="<?= e(language_html_code()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminTitle) ?> – Structura</title>
    <link rel="icon" href="<?= e(url('public/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('administrator/assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#main-content"><?= e(t('common.skip_to_content')) ?></a>
<div class="admin-shell">
    <?php require STRUCTURA_INCLUDES . '/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn topbar-menu" id="sidebar-toggle" aria-controls="admin-sidebar" aria-expanded="false"
                        aria-label="<?= e(t('topbar.menu_open')) ?>"
                        data-label-open="<?= e(t('topbar.menu_open')) ?>"
                        data-label-close="<?= e(t('topbar.menu_close')) ?>">
                    <?= svg_icon('menu', 20) ?>
                </button>
                <span class="topbar-current"><?= e($topbarTitle) ?></span>
            </div>
            <div class="topbar-right">
                <?= language_switcher('lang-switch--topbar') ?>
                <span class="topbar-divider" aria-hidden="true"></span>
                <a class="topbar-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('topbar.view_site_aria')) ?>">
                    <?= svg_icon('external', 15) ?><span><?= e(t('topbar.view_site')) ?></span>
                </a>
                <span class="topbar-divider" aria-hidden="true"></span>
                <div class="topbar-user" title="<?= e(t('topbar.logged_in_as', ['username' => $currentUser['username']])) ?>">
                    <span class="avatar" aria-hidden="true"><?= e($initial) ?></span>
                    <span class="topbar-user-name"><span class="sr-only"><?= e(t('topbar.logged_in_label')) ?> </span><?= e($currentUser['username']) ?></span>
                    <span class="badge topbar-user-role <?= $currentUser['role'] === 'admin' ? 'badge-role-admin' : 'badge-role-editor' ?>"><?= e($roleLabel) ?></span>
                </div>
                <form class="logout-form" action="<?= e(url('administrator/logout.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm topbar-logout">
                        <?= svg_icon('logout', 15) ?><span><?= e(t('topbar.logout')) ?></span>
                    </button>
                </form>
            </div>
        </header>

        <main class="admin-content" id="main-content">
            <?php if ($flashItems !== []): ?>
                <div class="flash-stack" aria-live="polite">
                    <?php foreach ($flashItems as $flashItem):
                        $flashType = (string) ($flashItem['type'] ?? 'info');
                        if (!in_array($flashType, ['success', 'error', 'warning', 'info'], true)) {
                            $flashType = 'info';
                        }
                        $flashIcon = match ($flashType) {
                            'success' => 'check-circle',
                            'error', 'warning' => 'alert',
                            default => 'info',
                        };
                        ?>
                        <div class="alert alert-<?= e($flashType) ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
                            <span class="alert-icon"><?= svg_icon($flashIcon, 18) ?></span>
                            <p class="alert-text"><?= e($flashItem['message'] ?? '') ?></p>
                            <button type="button" class="alert-close" data-dismiss-alert aria-label="<?= e(t('common.close_hint')) ?>"><?= svg_icon('x', 15) ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
