<?php
declare(strict_types=1);

define('STRUCTURA_AUTH_PUBLIC', true);

require __DIR__ . '/_init.php';

if (current_admin() !== null) {
    redirect('administrator/');
}

$errors = [];
$username = '';
$notice = isset($_GET['logged_out']) ? 'Sie wurden erfolgreich abgemeldet.' : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $username = trim(post_string('username'));
    $password = post_string('password');

    if ($username === '' || $password === '') {
        $errors[] = 'Bitte geben Sie Benutzername und Passwort ein.';
    } elseif (login_admin($username, $password)) {
        flash('success', 'Willkommen zurück, ' . $username . '.');
        redirect('administrator/');
    } else {
        // Kurze Verzögerung bremst automatisierte Anmeldeversuche.
        usleep(300000);
        $errors[] = 'Benutzername oder Passwort ist falsch.';
    }
}

$siteTitle = setting('site_title', 'Structura');
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Anmeldung – Structura</title>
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
                <span class="login-brand-sub">Content-Management-System</span>
            </div>
        </div>
        <div class="login-brand-mid">
            <p class="login-brand-claim">Inhalte verwalten.<br>Klar strukturiert.</p>
            <p class="login-brand-detail">Website: <?= e($siteTitle) ?></p>
        </div>
        <p class="login-brand-foot">Version <?= e(STRUCTURA_VERSION) ?></p>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <h1 class="login-title">Anmeldung</h1>
            <p class="login-lead">Melden Sie sich mit Ihrem Administratorkonto an.</p>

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
                    <label for="login-username">Benutzername</label>
                    <input class="form-control" type="text" id="login-username" name="username" value="<?= e($username) ?>"
                           maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
                </div>
                <div class="form-group">
                    <label for="login-password">Passwort</label>
                    <input class="form-control" type="password" id="login-password" name="password"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Anmelden</button>
            </form>

            <p class="login-back">
                <a href="<?= e(url('/')) ?>"><?= svg_icon('arrow-left', 14) ?>Zur öffentlichen Website</a>
            </p>
        </div>
    </section>
</main>
</body>
</html>
