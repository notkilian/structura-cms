<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$schemaReady = categories_ensure_schema();
$categories = $schemaReady ? categories_for_admin() : [];

$pageTitle = t('categories.title');
$topbarTitle = t('categories.title');
$activeNav = 'categories';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('categories.title')) ?></h1>
        <p class="page-lead"><?= e(t('categories.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/categories/create.php')) ?>">
            <?= svg_icon('plus', 16) ?><?= e(t('categories.new_category')) ?>
        </a>
    </div>
</div>

<?php if (!$schemaReady): ?>
    <div class="flash-stack">
        <div class="alert alert-error" role="alert">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('categories.error_schema')) ?></p>
        </div>
    </div>
<?php else: ?>
    <section class="panel" aria-labelledby="categories-title">
        <header class="panel-head">
            <h2 class="panel-title" id="categories-title"><?= e(t('categories.overview_title')) ?></h2>
            <span class="panel-count"><?= e(t_plural('categories.count', count($categories))) ?></span>
        </header>
        <?php if ($categories === []): ?>
            <div class="empty-state">
                <?= svg_icon('categories', 26) ?>
                <p><?= e(t('categories.empty')) ?></p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('administrator/categories/create.php')) ?>"><?= e(t('categories.create_first')) ?></a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table-categories">
                    <thead>
                        <tr>
                            <th><?= e(t('categories.field_name')) ?></th>
                            <th><?= e(t('categories.col_posts')) ?></th>
                            <th><?= e(t('table.created')) ?></th>
                            <th><?= e(t('table.changed')) ?></th>
                            <th class="col-actions"><span class="sr-only"><?= e(t('table.actions')) ?></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category):
                            $editUrl = url('administrator/categories/edit.php?id=' . (int) $category['id']);
                            $deleteUrl = url('administrator/categories/delete.php?id=' . (int) $category['id']);
                            $postsUrl = url('administrator/posts/?category=' . (int) $category['id']);
                            ?>
                            <tr>
                                <td class="cell-title">
                                    <a class="post-title-link" href="<?= e($editUrl) ?>"><?= e($category['name']) ?></a>
                                    <span class="post-slug"><?= e(url('kategorie/')) ?><?= e($category['slug']) ?></span>
                                </td>
                                <td>
                                    <a class="category-count" href="<?= e($postsUrl) ?>"><?= e(t_plural('posts.count', (int) $category['post_count'])) ?></a>
                                </td>
                                <td class="cell-muted"><?= e(format_date((string) $category['created_at'])) ?></td>
                                <td class="cell-muted"><?= e(format_date((string) $category['updated_at'])) ?></td>
                                <td class="col-actions">
                                    <div class="row-actions">
                                        <a class="link-action" href="<?= e($editUrl) ?>">
                                            <?= svg_icon('edit', 14) ?><?= e(t('common.edit')) ?>
                                        </a>
                                        <a class="link-action link-action--danger" href="<?= e($deleteUrl) ?>">
                                            <?= svg_icon('trash', 14) ?><?= e(t('posts.action_delete')) ?>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="panel-note">
            <?= svg_icon('info', 16) ?>
            <p><?= e(t('categories.info_text')) ?></p>
        </div>
    </section>
<?php endif; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
