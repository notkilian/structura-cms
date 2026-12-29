<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var array<string, mixed> $category */
/** @var list<array<string, mixed>> $posts */
/** @var string $siteTitle */
/** @var string $siteTagline */

$pageTitle = $category['name'] . ' – ' . $siteTitle;
$metaDescription = $siteTagline;
$bodyClass = 'page-category';
$activeCategorySlug = (string) $category['slug'];
$siteTitleIsHeading = false;
require template_path('header');
?>
<main id="main" class="site-main">
    <header class="category-header">
        <p class="post-back">
            <a href="<?= e(url('/')) ?>"><?= e(t('site.all_posts')) ?></a>
        </p>
        <h1 class="category-title"><?= e($category['name']) ?></h1>
    </header>

    <?php if ($posts === []): ?>
        <section class="empty-state" aria-labelledby="empty-title">
            <h2 class="empty-state-title" id="empty-title"><?= e(t('site.category_empty_title')) ?></h2>
            <p><?= e(t('site.category_empty_text')) ?></p>
        </section>
    <?php else: ?>
        <?php $showCategory = false; require template_path('post_list'); ?>
    <?php endif; ?>
</main>
<?php require template_path('footer'); ?>
