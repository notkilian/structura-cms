<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

if (!categories_ensure_schema()) {
    flash('error', t('categories.error_schema'));
    redirect('administrator/categories/');
}

$rawId = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_category_id'));
    redirect('administrator/categories/');
}

$category = category_find($id);
if ($category === null) {
    flash('error', t('flash.category_not_found'));
    redirect('administrator/categories/');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    try {
        category_delete((int) $id);
        flash('success', t('flash.category_deleted', ['name' => quote_text((string) $category['name'])]));
    } catch (RuntimeException $exception) {
        flash('error', $exception->getMessage());
    }
    redirect('administrator/categories/');
}

$postCount = category_post_count((int) $category['id']);

$pageTitle = t('categories.delete_title');
$topbarTitle = t('categories.delete_title');
$activeNav = 'categories';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('categories.delete_title')) ?></h1>
        <p class="page-lead"><?= e(t('categories.delete_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('categories.back_overview')) ?></a>
    </div>
</div>

<section class="panel confirm-panel" aria-labelledby="confirm-title">
    <div class="panel-body">
        <h2 class="confirm-title" id="confirm-title"><?= e(t('categories.delete_confirm_title')) ?></h2>
        <p class="confirm-lead"><?= e(t('categories.delete_confirm_lead')) ?></p>

        <div class="confirm-post">
            <p class="confirm-post-title"><?= e($category['name']) ?></p>
            <p class="confirm-post-meta">
                <span class="badge badge-role-admin"><?= e(t_plural('posts.count', $postCount)) ?></span>
                <span class="post-slug"><?= e(url('kategorie/')) ?><?= e($category['slug']) ?></span>
            </p>
        </div>

        <div class="alert alert-warning">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('categories.delete_warning')) ?></p>
        </div>

        <form class="confirm-actions" method="post" action="<?= e(url('administrator/categories/delete.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
            <button type="submit" class="btn btn-danger"><?= svg_icon('trash', 16) ?><?= e(t('categories.delete_submit')) ?></button>
            <a class="btn btn-secondary" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('common.cancel')) ?></a>
        </form>
    </div>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
