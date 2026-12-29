<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$status = query_string('status');
if (!in_array($status, ['', 'published', 'draft'], true)) {
    $status = '';
}
$search = query_string('q');
if (mb_strlen($search, 'UTF-8') > 200) {
    $search = mb_substr($search, 0, 200, 'UTF-8');
}

$posts = posts_for_admin($search, $status);
$hasFilter = $search !== '' || $status !== '';
$count = count($posts);
$countLabel = $count === 1 ? '1 Beitrag' : $count . ' Beiträge';

$pageTitle = 'Beiträge';
$topbarTitle = 'Beiträge';
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Beiträge</h1>
        <p class="page-lead">Beiträge suchen, filtern, veröffentlichen und bearbeiten.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/posts/create.php')) ?>">
            <?= svg_icon('plus', 16) ?>Neuer Beitrag
        </a>
    </div>
</div>

<section class="panel" aria-label="Beitragsliste">
    <form class="toolbar" method="get" action="<?= e(url('administrator/posts/')) ?>">
        <div class="toolbar-search">
            <label class="sr-only" for="filter-q">Nach Titel suchen</label>
            <span class="input-icon" aria-hidden="true"><?= svg_icon('search', 16) ?></span>
            <input class="form-control" type="search" id="filter-q" name="q" value="<?= e($search) ?>"
                   placeholder="Nach Titel suchen …" maxlength="200" autocomplete="off">
        </div>
        <div class="toolbar-field">
            <label class="sr-only" for="filter-status">Nach Status filtern</label>
            <select class="form-control" id="filter-status" name="status">
                <option value=""<?= $status === '' ? ' selected' : '' ?>>Alle Status</option>
                <option value="published"<?= $status === 'published' ? ' selected' : '' ?>>Veröffentlicht</option>
                <option value="draft"<?= $status === 'draft' ? ' selected' : '' ?>>Entwürfe</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Filtern</button>
        <?php if ($hasFilter): ?>
            <a class="btn btn-ghost" href="<?= e(url('administrator/posts/')) ?>">Zurücksetzen</a>
        <?php endif; ?>
    </form>

    <p class="result-meta" role="status"><?= e($countLabel) ?><?= $hasFilter ? ' gefunden' : '' ?></p>

    <?php if ($posts === []): ?>
        <div class="empty-state">
            <?= svg_icon($hasFilter ? 'search' : 'posts', 26) ?>
            <?php if ($hasFilter): ?>
                <p>Keine Beiträge entsprechen Ihrer Suche oder dem gewählten Filter.</p>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('administrator/posts/')) ?>">Filter zurücksetzen</a>
            <?php else: ?>
                <p>Es wurden noch keine Beiträge angelegt.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('administrator/posts/create.php')) ?>">Ersten Beitrag erstellen</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-posts">
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Status</th>
                        <th>Erstellt</th>
                        <th>Geändert</th>
                        <th class="col-actions">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post):
                        $isPublished = (int) $post['published'] === 1;
                        $editUrl = url('administrator/posts/edit.php?id=' . (int) $post['id']);
                        $deleteUrl = url('administrator/posts/delete.php?id=' . (int) $post['id']);
                        ?>
                        <tr>
                            <td class="cell-title">
                                <a class="post-title-link" href="<?= e($editUrl) ?>"><?= e($post['title']) ?></a>
                                <span class="post-slug"><?= e(url('beitrag/')) ?><?= e($post['slug']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? 'Veröffentlicht' : 'Entwurf') ?></span>
                            </td>
                            <td class="cell-muted"><?= e(format_date((string) $post['created_at'])) ?></td>
                            <td class="cell-muted"><?= e(format_date((string) $post['updated_at'])) ?></td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a class="link-action" href="<?= e($editUrl) ?>">Bearbeiten</a>
                                    <form class="inline-form" method="post" action="<?= e(url('administrator/posts/toggle.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                                        <input type="hidden" name="q" value="<?= e($search) ?>">
                                        <input type="hidden" name="status" value="<?= e($status) ?>">
                                        <button type="submit" class="link-action link-action--button"><?= e($isPublished ? 'Auf Entwurf setzen' : 'Veröffentlichen') ?></button>
                                    </form>
                                    <a class="link-action link-action--danger" href="<?= e($deleteUrl) ?>">Löschen</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
