<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var list<array<string, mixed>> $posts */
/** @var string $siteTitle */
/** @var string $siteTagline */

$pageTitle = $siteTitle;
$metaDescription = $siteTagline;
$bodyClass = 'page-home';
$siteTitleIsHeading = $posts !== [];
require __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <?php if ($posts === []): ?>
        <section class="empty-state" aria-labelledby="empty-title">
            <h1 id="empty-title">Noch keine Beiträge veröffentlicht</h1>
            <p>Sobald ein Beitrag veröffentlicht wird, erscheint er an dieser Stelle.</p>
        </section>
    <?php else: ?>
        <section class="post-list" aria-label="Veröffentlichte Beiträge">
            <?php foreach ($posts as $post):
                $publishedAt = (string) ($post['published_at'] ?? $post['created_at']);
                $postExcerpt = excerpt((string) $post['content']);
                ?>
                <article class="post-card">
                    <time class="post-date" datetime="<?= e(substr($publishedAt, 0, 10)) ?>"><?= e(format_date_long($publishedAt)) ?></time>
                    <h2 class="post-card-title">
                        <a href="<?= e(post_url($post)) ?>"><?= e($post['title']) ?></a>
                    </h2>
                    <?php if ($postExcerpt !== ''): ?>
                        <p class="post-excerpt"><?= e($postExcerpt) ?></p>
                    <?php endif; ?>
                    <a class="read-more" href="<?= e(post_url($post)) ?>" aria-hidden="true" tabindex="-1">Weiterlesen</a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/footer.php'; ?>
