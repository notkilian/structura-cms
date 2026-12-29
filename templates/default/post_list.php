<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var list<array<string, mixed>> $posts */
$categoriesById = is_array($categoriesById ?? null) ? $categoriesById : [];
$showCategory = $showCategory ?? true;
?>
<section class="post-list" aria-label="<?= e(t('site.posts_aria')) ?>">
    <?php foreach ($posts as $post):
        $publishedAt = (string) ($post['published_at'] ?? $post['created_at']);
        $postExcerpt = excerpt((string) $post['content']);
        $postCategory = null;
        if ($showCategory && !empty($post['category_id']) && isset($categoriesById[(int) $post['category_id']])) {
            $postCategory = $categoriesById[(int) $post['category_id']];
        }
        ?>
        <article class="post-card">
            <?php if ($postCategory !== null): ?>
                <a class="post-category" href="<?= e(category_url($postCategory)) ?>"><?= e($postCategory['name']) ?></a>
            <?php endif; ?>
            <time class="post-date" datetime="<?= e(substr($publishedAt, 0, 10)) ?>"><?= e(format_date_long($publishedAt)) ?></time>
            <h2 class="post-card-title">
                <a href="<?= e(post_url($post)) ?>"><?= e($post['title']) ?></a>
            </h2>
            <?php if ($postExcerpt !== ''): ?>
                <p class="post-excerpt"><?= e($postExcerpt) ?></p>
            <?php endif; ?>
            <a class="read-more" href="<?= e(post_url($post)) ?>" aria-hidden="true" tabindex="-1"><?= e(t('site.read_more')) ?></a>
        </article>
    <?php endforeach; ?>
</section>
