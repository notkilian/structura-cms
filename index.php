<?php
declare(strict_types=1);

/**
 * Structura CMS – öffentliches Frontend (Front Controller)
 *
 * Die URL /beitrag/<slug> wird per .htaccess auf diese Datei umgeschrieben.
 * Es werden ausschließlich veröffentlichte Beiträge ausgegeben.
 */

require __DIR__ . '/includes/bootstrap.php';
send_security_headers(false);

if (!is_installed()) {
    render_not_installed_page();
}

$siteTitle = setting('site_title', 'Structura');
$siteTagline = setting('site_tagline', '');
$route = is_string($_GET['route'] ?? null) ? (string) $_GET['route'] : 'home';

$baseVars = [
    'siteTitle' => $siteTitle,
    'siteTagline' => $siteTagline,
];

if ($route === 'home') {
    render_template('index', $baseVars + ['posts' => posts_published()]);
    exit;
}

if ($route === 'post') {
    $slug = is_string($_GET['slug'] ?? null) ? (string) $_GET['slug'] : '';
    $post = is_valid_slug($slug) ? post_find_published_by_slug($slug) : null;

    if ($post === null) {
        http_response_code(404);
        render_template('404', $baseVars);
        exit;
    }

    render_template('post', $baseVars + ['post' => $post]);
    exit;
}

http_response_code(404);
render_template('404', $baseVars);
