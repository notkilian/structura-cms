<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

$activeNav = $activeNav ?? '';
$navUser = current_user();
$navIsAdmin = is_admin_user($navUser);
?><aside class="sidebar" id="admin-sidebar" aria-label="<?= e(t('nav.main_aria')) ?>">
    <div class="sidebar-brand">
        <a class="brand" href="<?= e(url('administrator/')) ?>">
            <?= brand_mark(28) ?>
            <span class="brand-text">
                <span class="brand-name">Structura</span>
                <span class="brand-tag">CMS</span>
            </span>
        </a>
    </div>

    <nav class="sidebar-nav" aria-label="<?= e(t('nav.areas_aria')) ?>">
        <p class="nav-group-label" id="nav-group-workspace"><?= e(t('nav.workspace')) ?></p>
        <ul class="nav-list" aria-labelledby="nav-group-workspace">
            <li>
                <a class="nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>" href="<?= e(url('administrator/')) ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('dashboard', 18) ?><span><?= e(t('nav.dashboard')) ?></span>
                </a>
            </li>
            <li>
                <a class="nav-item<?= $activeNav === 'posts' ? ' is-active' : '' ?>" href="<?= e(url('administrator/posts/')) ?>"<?= $activeNav === 'posts' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('posts', 18) ?><span><?= e(t('nav.posts')) ?></span>
                </a>
            </li>
            <li>
                <a class="nav-item<?= $activeNav === 'categories' ? ' is-active' : '' ?>" href="<?= e(url('administrator/categories/')) ?>"<?= $activeNav === 'categories' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('categories', 18) ?><span><?= e(t('nav.categories')) ?></span>
                </a>
            </li>
        </ul>

        <p class="nav-group-label" id="nav-group-admin"><?= e(t('nav.management')) ?></p>
        <ul class="nav-list" aria-labelledby="nav-group-admin">
            <?php if ($navIsAdmin): ?>
                <li>
                    <a class="nav-item<?= $activeNav === 'users' ? ' is-active' : '' ?>" href="<?= e(url('administrator/users/')) ?>"<?= $activeNav === 'users' ? ' aria-current="page"' : '' ?>>
                        <?= svg_icon('users', 18) ?><span><?= e(t('nav.users')) ?></span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a class="nav-item<?= $activeNav === 'media' ? ' is-active' : '' ?>" href="<?= e(url('administrator/media/')) ?>"<?= $activeNav === 'media' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('folder', 18) ?><span><?= e(t('nav.media')) ?></span>
                </a>
            </li>
            <?php if ($navIsAdmin): ?>
                <li>
                    <a class="nav-item<?= $activeNav === 'settings' ? ' is-active' : '' ?>" href="<?= e(url('administrator/settings/')) ?>"<?= $activeNav === 'settings' ? ' aria-current="page"' : '' ?>>
                        <?= svg_icon('settings', 18) ?><span><?= e(t('nav.settings')) ?></span>
                    </a>
                </li>
                <li>
                    <a class="nav-item<?= $activeNav === 'updates' ? ' is-active' : '' ?>" href="<?= e(url('administrator/updates/')) ?>"<?= $activeNav === 'updates' ? ' aria-current="page"' : '' ?>>
                        <?= svg_icon('updates', 18) ?><span><?= e(t('nav.updates')) ?></span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a class="nav-item<?= $activeNav === 'profile' ? ' is-active' : '' ?>" href="<?= e(url('administrator/profile/')) ?>"<?= $activeNav === 'profile' ? ' aria-current="page"' : '' ?>>
                    <?= svg_icon('key', 18) ?><span><?= e(t('nav.profile')) ?></span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <span class="sidebar-version">Structura <span>v<?= e(STRUCTURA_VERSION) ?></span></span>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebar-overlay" hidden></div>
