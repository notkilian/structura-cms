<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$rawId = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_post_id'));
    redirect('administrator/posts/');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $post = post_find($id);
    if ($post === null) {
        flash('error', t('flash.post_not_found'));
        redirect('administrator/posts/');
    }

    post_delete($id);
    flash('success', t('flash.post_deleted', ['title' => quote_text((string) $post['title'])]));
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', t('flash.post_not_found'));
    redirect('administrator/posts/');
}

$isPublished = (int) $post['published'] === 1;

$pageTitle = t('posts.delete_title');
$topbarTitle = t('posts.topbar_delete');
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('posts.delete_title')) ?></h1>
        <p class="page-lead"><?= e(t('posts.delete_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('posts.back_overview')) ?></a>
    </div>
</div>

<section class="panel confirm-panel" aria-labelledby="confirm-title">
    <div class="panel-body">
        <h2 class="confirm-title" id="confirm-title"><?= e(t('posts.delete_confirm_title')) ?></h2>
        <p class="confirm-lead"><?= e(t('posts.delete_confirm_lead')) ?></p>

        <div class="confirm-post">
            <p class="confirm-post-title"><?= e($post['title']) ?></p>
            <p class="confirm-post-meta">
                <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? t('status.published') : t('status.draft')) ?></span>
                <span class="post-slug"><?= e(url('beitrag/')) ?><?= e($post['slug']) ?></span>
            </p>
        </div>

        <div class="alert alert-warning">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('posts.delete_warning')) ?></p>
        </div>

        <form class="confirm-actions" method="post" action="<?= e(url('administrator/posts/delete.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
            <button type="submit" class="btn btn-danger"><?= svg_icon('trash', 16) ?><?= e(t('posts.delete_submit')) ?></button>
            <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('common.cancel')) ?></a>
        </form>
    </div>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
