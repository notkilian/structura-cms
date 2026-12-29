<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var string $siteTitle */
/** @var string $siteTagline */

$pageTitle = t('site.not_found_title') . ' – ' . $siteTitle;
$metaDescription = '';
$bodyClass = 'page-404';
require __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <section class="not-found">
        <p class="not-found-code">404</p>
        <h1><?= e(t('site.not_found_title')) ?></h1>
        <p><?= e(t('site.not_found_text')) ?></p>
        <p><a class="read-more" href="<?= e(url('/')) ?>"><?= e(t('site.not_found_home')) ?></a></p>
    </section>
</main>
<?php require __DIR__ . '/footer.php'; ?>
