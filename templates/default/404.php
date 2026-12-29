<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var string $siteTitle */
/** @var string $siteTagline */

$notFoundText = isset($notFoundText) && is_string($notFoundText) ? $notFoundText : t('site.not_found_text');
$pageTitle = t('site.not_found_title') . ' – ' . $siteTitle;
$metaDescription = '';
$bodyClass = 'page-404';
require template_path('header');
?>
<main id="main" class="site-main">
    <section class="not-found">
        <p class="not-found-code">404</p>
        <h1><?= e(t('site.not_found_title')) ?></h1>
        <p><?= e($notFoundText) ?></p>
        <p><a class="read-more" href="<?= e(url('/')) ?>"><?= e(t('site.not_found_home')) ?></a></p>
    </section>
</main>
<?php require template_path('footer'); ?>
