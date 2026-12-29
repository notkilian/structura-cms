<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

$pageTitle = $pageTitle ?? $siteTitle;
$metaDescription = $metaDescription ?? '';
$bodyClass = $bodyClass ?? '';
?><!doctype html>
<html lang="<?= e(language_html_code()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>
    <link rel="icon" href="<?= e(url('public/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(template_asset('style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main"><?= e(t('common.skip_to_content')) ?></a>
<header class="site-header">
    <div class="site-header-inner">
        <div class="site-brand">
            <?php if (!empty($siteTitleIsHeading)): ?>
                <h1 class="site-title"><a href="<?= e(url('/')) ?>"><?= e($siteTitle) ?></a></h1>
            <?php else: ?>
                <a class="site-title" href="<?= e(url('/')) ?>"><?= e($siteTitle) ?></a>
            <?php endif; ?>
            <?php if ($siteTagline !== ''): ?>
                <p class="site-tagline"><?= e($siteTagline) ?></p>
            <?php endif; ?>
        </div>
        <?= language_switcher('lang-switch--site') ?>
    </div>
</header>
