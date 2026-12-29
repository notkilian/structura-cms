<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/** @var string $siteTitle */
/** @var string $siteTagline */

$pageTitle = 'Seite nicht gefunden – ' . $siteTitle;
$metaDescription = '';
$bodyClass = 'page-404';
require __DIR__ . '/header.php';
?>
<main id="main" class="site-main">
    <section class="not-found">
        <p class="not-found-code">404</p>
        <h1>Seite nicht gefunden</h1>
        <p>Der gewünschte Beitrag existiert nicht oder ist nicht veröffentlicht.</p>
        <p><a class="read-more" href="<?= e(url('/')) ?>">Zur Startseite</a></p>
    </section>
</main>
<?php require __DIR__ . '/footer.php'; ?>
