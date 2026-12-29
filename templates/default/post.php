<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var array<string, mixed> $post */
/** @var string $siteTitle */
/** @var string $siteTagline */

$publishedAt = (string) ($post['published_at'] ?? $post['created_at']);
$paragraphs = text_paragraphs((string) $post['content']);

$pageTitle = $post['title'] . ' – ' . $siteTitle;
$metaDescription = excerpt((string) $post['content'], 160) ?: $siteTagline;
$bodyClass = 'page-post';
require __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <article class="post">
        <header class="post-header">
            <p class="post-back">
                <a href="<?= e(url('/')) ?>"><?= e(t('site.all_posts')) ?></a>
            </p>
            <h1 class="post-title"><?= e($post['title']) ?></h1>
            <time class="post-date" datetime="<?= e(substr($publishedAt, 0, 10)) ?>"><?= e(format_date_long($publishedAt)) ?></time>
        </header>

        <?php if ($paragraphs !== []): ?>
            <div class="post-content">
                <?php foreach ($paragraphs as $paragraph): ?>
                    <p><?= nl2br(e($paragraph), false) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

    <nav class="post-footer-nav" aria-label="<?= e(t('site.post_nav_aria')) ?>">
        <a href="<?= e(url('/')) ?>"><?= e(t('site.all_posts')) ?></a>
    </nav>
</main>
<?php require __DIR__ . '/footer.php'; ?>
