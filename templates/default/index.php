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
require template_path('header');
?>
<main id="main" class="site-main">
    <?php if ($posts === []): ?>
        <section class="empty-state" aria-labelledby="empty-title">
            <h1 id="empty-title"><?= e(t('site.empty_title')) ?></h1>
            <p><?= e(t('site.empty_text')) ?></p>
        </section>
    <?php else: ?>
        <?php $showCategory = true; require template_path('post_list'); ?>
    <?php endif; ?>
</main>
<?php require template_path('footer'); ?>
