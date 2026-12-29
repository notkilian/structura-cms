<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$rawId = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', 'Ungültige Beitrags-ID.');
    redirect('administrator/posts/');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $post = post_find($id);
    if ($post === null) {
        flash('error', 'Der Beitrag wurde nicht gefunden.');
        redirect('administrator/posts/');
    }

    post_delete($id);
    flash('success', 'Beitrag „' . $post['title'] . '“ wurde gelöscht.');
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', 'Der Beitrag wurde nicht gefunden.');
    redirect('administrator/posts/');
}

$isPublished = (int) $post['published'] === 1;

$pageTitle = 'Beitrag löschen';
$topbarTitle = 'Beiträge / Beitrag löschen';
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Beitrag löschen</h1>
        <p class="page-lead">Bestätigen Sie das Löschen, bevor der Beitrag endgültig entfernt wird.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>">Zur Übersicht</a>
    </div>
</div>

<section class="panel confirm-panel" aria-labelledby="confirm-title">
    <div class="panel-body">
        <h2 class="confirm-title" id="confirm-title">Sicherheitsabfrage</h2>
        <p class="confirm-lead">Soll der folgende Beitrag endgültig gelöscht werden?</p>

        <div class="confirm-post">
            <p class="confirm-post-title"><?= e($post['title']) ?></p>
            <p class="confirm-post-meta">
                <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? 'Veröffentlicht' : 'Entwurf') ?></span>
                <span class="post-slug"><?= e(url('beitrag/')) ?><?= e($post['slug']) ?></span>
            </p>
        </div>

        <div class="alert alert-warning">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text">Diese Aktion kann nicht rückgängig gemacht werden. Der Beitrag wird dauerhaft aus der Datenbank entfernt.</p>
        </div>

        <form class="confirm-actions" method="post" action="<?= e(url('administrator/posts/delete.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
            <button type="submit" class="btn btn-danger"><?= svg_icon('trash', 16) ?>Endgültig löschen</button>
            <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>">Abbrechen</a>
        </form>
    </div>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
