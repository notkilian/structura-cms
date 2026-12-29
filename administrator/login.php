<?php
declare(strict_types=1);

define('STRUCTURA_AUTH_PUBLIC', true);

require __DIR__ . '/_init.php';

if (current_admin() !== null) {
    redirect('administrator/');
}

$errors = [];
$username = '';
$notice = isset($_GET['logged_out']) ? t('flash.logged_out') : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $username = trim(post_string('username'));
    $password = post_string('password');

    if ($username === '' || $password === '') {
        $errors[] = t('login.error_required');
    } elseif (login_admin($username, $password)) {
        flash('success', t('flash.welcome', ['username' => $username]));
        redirect('administrator/');
    } else {
        // Kurze Verzögerung bremst automatisierte Anmeldeversuche.
        usleep(300000);
        $errors[] = t('login.error_invalid');
    }
}

$siteTitle = setting('site_title', 'Structura');
?><!doctype html>
<html lang="<?= e(language_html_code()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('login.title')) ?> – Structura</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= e(url('public/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('administrator/assets/css/admin.css')) ?>">
</head>
<body class="login-body">
<main class="login-shell">
    <section class="login-brand" aria-label="Structura">
        <div class="login-brand-top">
            <?= brand_mark(34) ?>
            <div class="login-brand-text">
                <span class="login-brand-name">Structura</span>
                <span class="login-brand-sub"><?= e(t('login.brand_sub')) ?></span>
            </div>
        </div>
        <div class="login-brand-mid">
            <p class="login-brand-claim"><?= e(t('login.claim_1')) ?><br><?= e(t('login.claim_2')) ?></p>
            <p class="login-brand-detail"><?= e(t('login.website', ['site' => $siteTitle])) ?></p>
        </div>
        <p class="login-brand-foot"><?= e(t('common.version', ['version' => STRUCTURA_VERSION])) ?></p>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <div class="login-card-top">
                <?= language_switcher('lang-switch--login') ?>
            </div>
            <h1 class="login-title"><?= e(t('login.title')) ?></h1>
            <p class="login-lead"><?= e(t('login.lead')) ?></p>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-info" role="status">
                    <span class="alert-icon"><?= svg_icon('info', 18) ?></span>
                    <p class="alert-text"><?= e($notice) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <?php foreach ($errors as $error): ?>
                            <p class="alert-text"><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form class="login-form" method="post" action="<?= e(url('administrator/login.php')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="login-username"><?= e(t('login.username')) ?></label>
                    <input class="form-control" type="text" id="login-username" name="username" value="<?= e($username) ?>"
                           maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
                </div>
                <div class="form-group">
                    <label for="login-password"><?= e(t('login.password')) ?></label>
                    <input class="form-control" type="password" id="login-password" name="password"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><?= e(t('login.submit')) ?></button>
            </form>

            <p class="login-back">
                <a href="<?= e(url('/')) ?>"><?= svg_icon('arrow-left', 14) ?><?= e(t('login.back')) ?></a>
            </p>
        </div>
    </section>
</main>
</body>
</html>
