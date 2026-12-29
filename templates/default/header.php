<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

$pageTitle = $pageTitle ?? $siteTitle;
$metaDescription = $metaDescription ?? '';
$bodyClass = $bodyClass ?? '';
$headerCategories = is_array($headerCategories ?? null) ? $headerCategories : [];
$activeCategorySlug = is_string($activeCategorySlug ?? null) ? $activeCategorySlug : '';
$siteLogoUrl = is_string($siteLogoUrl ?? null) ? $siteLogoUrl : (function_exists('site_logo_url') ? site_logo_url() : '');
$siteShowTitle = isset($siteShowTitle)
    ? (bool) $siteShowTitle
    : (function_exists('site_show_title_enabled') ? site_show_title_enabled() : true);
$showLogo = $siteLogoUrl !== '';
// Ohne Logo bleibt der Titel immer sichtbar; mit Logo steuert die Einstellung die Anzeige.
$showTitle = !$showLogo || $siteShowTitle;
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
    <?php if ($headerCategories !== []): ?>
        <script src="<?= e(template_asset('nav.js')) ?>" defer></script>
    <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main"><?= e(t('common.skip_to_content')) ?></a>
<header class="site-header" data-nav-breakpoint="640">
    <div class="site-header-inner">
        <div class="site-brand">
            <?php if ($showLogo && $showTitle): ?>
                <?php if (!empty($siteTitleIsHeading)): ?>
                    <h1 class="site-title site-title--with-logo">
                        <a class="site-brand-link" href="<?= e(url('/')) ?>">
                            <img class="site-logo" src="<?= e($siteLogoUrl) ?>" alt="">
                            <span class="site-title-text"><?= e($siteTitle) ?></span>
                        </a>
                    </h1>
                <?php else: ?>
                    <a class="site-title site-title--with-logo" href="<?= e(url('/')) ?>">
                        <img class="site-logo" src="<?= e($siteLogoUrl) ?>" alt="">
                        <span class="site-title-text"><?= e($siteTitle) ?></span>
                    </a>
                <?php endif; ?>
            <?php elseif ($showLogo): ?>
                <?php if (!empty($siteTitleIsHeading)): ?>
                    <h1 class="site-title site-title--logo">
                        <a class="site-logo-link" href="<?= e(url('/')) ?>">
                            <img class="site-logo" src="<?= e($siteLogoUrl) ?>" alt="<?= e($siteTitle) ?>">
                        </a>
                    </h1>
                <?php else: ?>
                    <a class="site-title site-title--logo" href="<?= e(url('/')) ?>">
                        <img class="site-logo" src="<?= e($siteLogoUrl) ?>" alt="<?= e($siteTitle) ?>">
                    </a>
                <?php endif; ?>
            <?php elseif (!empty($siteTitleIsHeading)): ?>
                <h1 class="site-title"><a href="<?= e(url('/')) ?>"><?= e($siteTitle) ?></a></h1>
            <?php else: ?>
                <a class="site-title" href="<?= e(url('/')) ?>"><?= e($siteTitle) ?></a>
            <?php endif; ?>
            <?php if ($siteTagline !== ''): ?>
                <p class="site-tagline"><?= e($siteTagline) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($headerCategories !== []): ?>
            <button class="site-nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('nav.menu')) ?>" hidden>
                <?= svg_icon('menu', 22) ?>
            </button>
            <nav class="site-nav" id="site-nav" aria-label="<?= e(t('nav.categories')) ?>">
                <ul class="site-nav-list">
                    <?php foreach ($headerCategories as $navCategory):
                        $isActiveCategory = $activeCategorySlug !== '' && $activeCategorySlug === (string) $navCategory['slug'];
                        $categoryCurrent = $isActiveCategory ? ($bodyClass === 'page-category' ? 'page' : 'true') : '';
                        ?>
                        <li>
                            <a class="site-nav-link<?= $isActiveCategory ? ' is-active' : '' ?>"
                               href="<?= e(category_url($navCategory)) ?>"<?= $categoryCurrent !== '' ? ' aria-current="' . e($categoryCurrent) . '"' : '' ?>><?= e($navCategory['name']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</header>
