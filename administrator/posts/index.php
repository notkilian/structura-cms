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

$categories = categories_all();
$categoriesById = [];
foreach ($categories as $category) {
    $categoriesById[(int) $category['id']] = $category;
}
$categoryParam = query_string('category');
$categoryId = ctype_digit($categoryParam) ? (int) $categoryParam : 0;
if ($categoryId > 0 && !isset($categoriesById[$categoryId])) {
    $categoryId = 0;
}

$posts = posts_for_admin($search, $status, $categoryId > 0 ? $categoryId : null);
$hasFilter = $search !== '' || $status !== '' || $categoryId > 0;
$count = count($posts);
$countLabel = $hasFilter
    ? t_plural('posts.count_found', $count)
    : t_plural('posts.count', $count);

$pageTitle = t('nav.posts');
$topbarTitle = t('nav.posts');
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('nav.posts')) ?></h1>
        <p class="page-lead"><?= e(t('posts.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/posts/create.php')) ?>">
            <?= svg_icon('plus', 16) ?><?= e(t('posts.new_title')) ?>
        </a>
    </div>
</div>

<section class="panel" aria-label="<?= e(t('posts.list_aria')) ?>">
    <form class="toolbar" method="get" action="<?= e(url('administrator/posts/')) ?>">
        <div class="toolbar-search">
            <label class="sr-only" for="filter-q"><?= e(t('posts.search_label')) ?></label>
            <span class="input-icon" aria-hidden="true"><?= svg_icon('search', 16) ?></span>
            <input class="form-control" type="search" id="filter-q" name="q" value="<?= e($search) ?>"
                   placeholder="<?= e(t('posts.search_placeholder')) ?>" maxlength="200" autocomplete="off">
        </div>
        <div class="toolbar-field">
            <label class="sr-only" for="filter-status"><?= e(t('posts.filter_label')) ?></label>
            <select class="form-control" id="filter-status" name="status">
                <option value=""<?= $status === '' ? ' selected' : '' ?>><?= e(t('posts.filter_all')) ?></option>
                <option value="published"<?= $status === 'published' ? ' selected' : '' ?>><?= e(t('status.published')) ?></option>
                <option value="draft"<?= $status === 'draft' ? ' selected' : '' ?>><?= e(t('dashboard.stat_drafts')) ?></option>
            </select>
        </div>
        <div class="toolbar-field">
            <label class="sr-only" for="filter-category"><?= e(t('posts.filter_category_label')) ?></label>
            <select class="form-control" id="filter-category" name="category">
                <option value=""><?= e(t('categories.filter_all')) ?></option>
                <?php foreach ($categories as $filterCategory): ?>
                    <option value="<?= (int) $filterCategory['id'] ?>"<?= $categoryId === (int) $filterCategory['id'] ? ' selected' : '' ?>><?= e($filterCategory['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary"><?= e(t('posts.filter_submit')) ?></button>
        <?php if ($hasFilter): ?>
            <a class="btn btn-ghost" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('posts.reset')) ?></a>
        <?php endif; ?>
    </form>

    <p class="result-meta" role="status"><?= e($countLabel) ?></p>

    <?php if ($posts === []): ?>
        <div class="empty-state">
            <?= svg_icon($hasFilter ? 'search' : 'posts', 26) ?>
            <?php if ($hasFilter): ?>
                <p><?= e(t('posts.empty_filter')) ?></p>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('posts.empty_filter_reset')) ?></a>
            <?php else: ?>
                <p><?= e(t('posts.empty')) ?></p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('administrator/posts/create.php')) ?>"><?= e(t('posts.create_first')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-posts">
                <thead>
                    <tr>
                        <th><?= e(t('table.title')) ?></th>
                        <th><?= e(t('table.category')) ?></th>
                        <th><?= e(t('table.status')) ?></th>
                        <th><?= e(t('table.created')) ?></th>
                        <th><?= e(t('table.changed')) ?></th>
                        <th class="col-actions"><?= e(t('table.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post):
                        $isPublished = (int) $post['published'] === 1;
                        $postCategory = $post['category_id'] !== null ? ($categoriesById[(int) $post['category_id']] ?? null) : null;
                        $editUrl = url('administrator/posts/edit.php?id=' . (int) $post['id']);
                        $deleteUrl = url('administrator/posts/delete.php?id=' . (int) $post['id']);
                        ?>
                        <tr>
                            <td class="cell-title">
                                <a class="post-title-link" href="<?= e($editUrl) ?>"><?= e($post['title']) ?></a>
                                <span class="post-slug"><?= e(url('beitrag/')) ?><?= e($post['slug']) ?></span>
                            </td>
                            <td class="cell-category">
                                <?php if ($postCategory !== null): ?>
                                    <a class="category-link" href="<?= e(url('administrator/posts/?category=' . (int) $postCategory['id'])) ?>"><?= e($postCategory['name']) ?></a>
                                <?php else: ?>
                                    <span class="cell-muted">–</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $isPublished ? 'badge-published' : 'badge-draft' ?>"><?= e($isPublished ? t('status.published') : t('status.draft')) ?></span>
                            </td>
                            <td class="cell-muted"><?= e(format_date((string) $post['created_at'])) ?></td>
                            <td class="cell-muted"><?= e(format_date((string) $post['updated_at'])) ?></td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a class="link-action" href="<?= e($editUrl) ?>"><?= e(t('common.edit')) ?></a>
                                    <form class="inline-form" method="post" action="<?= e(url('administrator/posts/toggle.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                                        <input type="hidden" name="q" value="<?= e($search) ?>">
                                        <input type="hidden" name="status" value="<?= e($status) ?>">
                                        <input type="hidden" name="category" value="<?= $categoryId > 0 ? (int) $categoryId : '' ?>">
                                        <button type="submit" class="link-action link-action--button"><?= e($isPublished ? t('posts.action_unpublish') : t('posts.action_publish')) ?></button>
                                    </form>
                                    <a class="link-action link-action--danger" href="<?= e($deleteUrl) ?>"><?= e(t('posts.action_delete')) ?></a>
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
