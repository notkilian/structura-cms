<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

$activeNav = $activeNav ?? '';
?><aside class="sidebar" id="admin-sidebar" aria-label="Hauptnavigation">
    <div class="sidebar-brand">
        <a class="brand" href="<?= e(url('administrator/')) ?>">
            <?= brand_mark(28) ?>
            <span class="brand-text">
                <span class="brand-name">Structura</span>
                <span class="brand-tag">CMS</span>
            </span>
        </a>
    </div>

    <nav class="sidebar-nav" aria-label="Bereiche">
        <p class="nav-group-label" id="nav-group-workspace">Workspace</p>
        <ul class="nav-list" aria-labelledby="nav-group-workspace">
            <li>
                <a class="nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>" href="<?= e(url('administrator/')) ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('dashboard', 18) ?><span>Dashboard</span>
                </a>
            </li>
            <li>
                <a class="nav-item<?= $activeNav === 'posts' ? ' is-active' : '' ?>" href="<?= e(url('administrator/posts/')) ?>"<?= $activeNav === 'posts' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('posts', 18) ?><span>Beiträge</span>
                </a>
            </li>
            <li>
                <span class="nav-item is-planned" aria-disabled="true" title="Kategorien sind für eine spätere Version geplant">
                    <?= svg_icon('categories', 18) ?><span>Kategorien</span><span class="nav-soon">Bald</span>
                </span>
            </li>
        </ul>

        <p class="nav-group-label" id="nav-group-admin">Verwaltung</p>
        <ul class="nav-list" aria-labelledby="nav-group-admin">
            <li>
                <a class="nav-item<?= $activeNav === 'users' ? ' is-active' : '' ?>" href="<?= e(url('administrator/users/')) ?>"<?= $activeNav === 'users' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('users', 18) ?><span>Benutzer</span>
                </a>
            </li>
            <li>
                <a class="nav-item<?= $activeNav === 'settings' ? ' is-active' : '' ?>" href="<?= e(url('administrator/settings/')) ?>"<?= $activeNav === 'settings' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('settings', 18) ?><span>Einstellungen</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <span class="sidebar-version">Structura <span>v<?= e(STRUCTURA_VERSION) ?></span></span>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebar-overlay" hidden></div>
