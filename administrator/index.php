<?php
declare(strict_types=1);

require __DIR__ . '/_init.php';

$counts = post_counts();
$recentPosts = posts_recent(5);
$latestPublication = latest_publication_date();
$siteTitle = setting('site_title', 'Structura');
$siteUrl = absolute_url('/');
$templateName = active_template();

$pageTitle = 'Dashboard';
$topbarTitle = 'Dashboard';
$activeNav = 'dashboard';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Dashboard</h1>
        <p class="page-lead">Überblick über Beiträge und Website-Status.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/posts/create.php')) ?>">
            <?= svg_icon('plus', 16) ?>Neuer Beitrag
        </a>
    </div>
</div>

<section class="stat-grid" aria-label="Kennzahlen">
    <a class="stat-card stat-card--blue" href="<?= e(url('administrator/posts/')) ?>">
        <span class="stat-icon"><?= svg_icon('posts', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label">Beiträge gesamt</span>
            <span class="stat-value"><?= e((string) $counts['total']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true">Alle anzeigen</span>
    </a>
    <a class="stat-card stat-card--green" href="<?= e(url('administrator/posts/?status=published')) ?>">
        <span class="stat-icon"><?= svg_icon('check-circle', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label">Veröffentlicht</span>
            <span class="stat-value"><?= e((string) $counts['published']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true">Anzeigen</span>
    </a>
    <a class="stat-card stat-card--orange" href="<?= e(url('administrator/posts/?status=draft')) ?>">
        <span class="stat-icon"><?= svg_icon('edit', 19) ?></span>
        <span class="stat-body">
            <span class="stat-label">Entwürfe</span>
            <span class="stat-value"><?= e((string) $counts['drafts']) ?></span>
        </span>
        <span class="stat-more" aria-hidden="true">Anzeigen</span>
    </a>
</section>

<div class="dash-grid">
    <section class="panel" aria-labelledby="recent-title">
        <header class="panel-head">
            <h2 class="panel-title" id="recent-title">Zuletzt bearbeitet</h2>
            <a class="panel-link" href="<?= e(url('administrator/posts/')) ?>">Alle Beiträge</a>
        </header>
        <?php if ($recentPosts === []): ?>
            <div class="empty-state">
                <?= svg_icon('posts', 26) ?>
                <p>Es gibt noch keine Beiträge.</p>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('administrator/posts/create.php')) ?>">Ersten Beitrag erstellen</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Titel</th>
                            <th>Status</th>
                            <th>Geändert</th>
                            <th class="col-actions"><span class="sr-only">Aktion</span></th>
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
                                    <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? 'Veröffentlicht' : 'Entwurf') ?></span>
                                </td>
                                <td class="cell-muted"><?= e(format_date((string) $post['updated_at'])) ?></td>
                                <td class="col-actions">
                                    <a class="link-action" href="<?= e($editUrl) ?>">Bearbeiten</a>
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
                <h2 class="panel-title" id="quick-title">Schnellzugriff</h2>
            </header>
            <div class="panel-body quick-links">
                <a class="quick-link" href="<?= e(url('administrator/posts/create.php')) ?>">
                    <?= svg_icon('plus', 17) ?><span>Neuer Beitrag</span>
                </a>
                <a class="quick-link" href="<?= e(url('administrator/posts/')) ?>">
                    <?= svg_icon('posts', 17) ?><span>Beitragsverwaltung</span>
                </a>
                <a class="quick-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
                    <?= svg_icon('external', 17) ?><span>Website ansehen</span>
                </a>
            </div>
        </section>

        <section class="panel panel--teal" aria-labelledby="status-title">
            <header class="panel-head">
                <h2 class="panel-title" id="status-title"><?= svg_icon('globe', 17) ?>Website-Status</h2>
                <span class="badge badge-published">Online</span>
            </header>
            <div class="panel-body">
                <dl class="detail-list">
                    <div><dt>Website</dt><dd><?= e($siteTitle) ?></dd></div>
                    <div><dt>Adresse</dt><dd class="break"><?= e($siteUrl) ?></dd></div>
                    <div><dt>Template</dt><dd><?= e($templateName) ?></dd></div>
                    <div><dt>Letzte Veröffentlichung</dt><dd><?= $latestPublication !== null ? e(format_date_long($latestPublication)) : 'Noch keine' ?></dd></div>
                    <div><dt>Structura</dt><dd>Version <?= e(STRUCTURA_VERSION) ?></dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
