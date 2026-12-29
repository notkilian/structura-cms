<?php
declare(strict_types=1);

require __DIR__ . '/_init.php';

$counts = post_counts();
$recentPosts = posts_recent(5);
$latestPublication = latest_publication_date();
$siteTitle = setting('site_title', 'Structura');
$siteUrl = absolute_url('/');
$templateName = active_template();

$pageTitle = t('nav.dashboard');
$topbarTitle = t('nav.dashboard');
$activeNav = 'dashboard';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('nav.dashboard')) ?></h1>
        <p class="page-lead"><?= e(t('dashboard.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/posts/create.php')) ?>">
            <?= svg_icon('plus', 16) ?><?= e(t('dashboard.new_post')) ?>
        </a>
    </div>
</div>

<section class="stat-grid" aria-label="<?= e(t('dashboard.stats_aria')) ?>">
    <a class="stat-card stat-card--blue" href="<?= e(url('administrator/posts/')) ?>">
        <span class="stat-icon"><?= svg_icon('posts', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label"><?= e(t('dashboard.stat_total')) ?></span>
            <span class="stat-value"><?= e((string) $counts['total']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true"><?= e(t('dashboard.show_all')) ?></span>
    </a>
    <a class="stat-card stat-card--green" href="<?= e(url('administrator/posts/?status=published')) ?>">
        <span class="stat-icon"><?= svg_icon('check-circle', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label"><?= e(t('dashboard.stat_published')) ?></span>
            <span class="stat-value"><?= e((string) $counts['published']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true"><?= e(t('dashboard.show')) ?></span>
    </a>
    <a class="stat-card stat-card--orange" href="<?= e(url('administrator/posts/?status=draft')) ?>">
        <span class="stat-icon"><?= svg_icon('edit', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label"><?= e(t('dashboard.stat_drafts')) ?></span>
            <span class="stat-value"><?= e((string) $counts['drafts']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true"><?= e(t('dashboard.show')) ?></span>
    </a>
</section>

<div class="dash-grid">
    <section class="panel" aria-labelledby="recent-title">
        <header class="panel-head">
            <h2 class="panel-title" id="recent-title"><?= e(t('dashboard.recent')) ?></h2>
            <a class="panel-link" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('dashboard.all_posts')) ?></a>
        </header>
        <?php if ($recentPosts === []): ?>
            <div class="empty-state">
                <?= svg_icon('posts', 26) ?>
                <p><?= e(t('dashboard.empty')) ?></p>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('administrator/posts/create.php')) ?>"><?= e(t('dashboard.create_first')) ?></a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= e(t('table.title')) ?></th>
                            <th><?= e(t('table.status')) ?></th>
                            <th><?= e(t('table.changed')) ?></th>
                            <th class="col-actions"><span class="sr-only"><?= e(t('table.action')) ?></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPosts as $post):
                            $isPublished = (int) $post['published'] === 1;
                            $editUrl = url('administrator/posts/edit.php?id=' . (int) $post['id']);
                            ?>
                            <tr>
                                <td class="cell-title">
                                    <a class="post-title-link" href="<?= e($editUrl) ?>"><?= e($post['title']) ?></a>
                                </td>
                                <td>
                                    <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? t('status.published') : t('status.draft')) ?></span>
                                </td>
                                <td class="cell-muted"><?= e(format_date((string) $post['updated_at'])) ?></td>
                                <td class="col-actions">
                                    <a class="link-action" href="<?= e($editUrl) ?>"><?= e(t('common.edit')) ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="dash-side">
        <section class="panel" aria-labelledby="quick-title">
            <header class="panel-head">
                <h2 class="panel-title" id="quick-title"><?= e(t('dashboard.quick')) ?></h2>
            </header>
            <div class="panel-body quick-links">
                <a class="quick-link" href="<?= e(url('administrator/posts/create.php')) ?>">
                    <?= svg_icon('plus', 17) ?><span><?= e(t('dashboard.quick_new')) ?></span>
                </a>
                <a class="quick-link" href="<?= e(url('administrator/posts/')) ?>">
                    <?= svg_icon('posts', 17) ?><span><?= e(t('dashboard.quick_posts')) ?></span>
                </a>
                <a class="quick-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
                    <?= svg_icon('external', 17) ?><span><?= e(t('dashboard.quick_site')) ?></span>
                </a>
            </div>
        </section>

        <section class="panel panel--teal" aria-labelledby="status-title">
            <header class="panel-head">
                <h2 class="panel-title" id="status-title"><?= svg_icon('globe', 17) ?><?= e(t('dashboard.status_title')) ?></h2>
                <span class="badge badge-published"><?= e(t('dashboard.status_online')) ?></span>
            </header>
            <div class="panel-body">
                <dl class="detail-list">
                    <div><dt><?= e(t('dashboard.detail_site')) ?></dt><dd><?= e($siteTitle) ?></dd></div>
                    <div><dt><?= e(t('dashboard.detail_url')) ?></dt><dd class="break"><?= e($siteUrl) ?></dd></div>
                    <div><dt><?= e(t('dashboard.detail_template')) ?></dt><dd><?= e($templateName) ?></dd></div>
                    <div><dt><?= e(t('dashboard.detail_latest')) ?></dt><dd><?= $latestPublication !== null ? e(format_date_long($latestPublication)) : e(t('dashboard.detail_latest_none')) ?></dd></div>
                    <div><dt>Structura</dt><dd><?= e(t('common.version', ['version' => STRUCTURA_VERSION])) ?></dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
