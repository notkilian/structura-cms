<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$input = [
    'site_title' => setting('site_title', 'Structura'),
    'site_tagline' => setting('site_tagline', ''),
];
$fieldErrors = [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'site_title' => trim(post_string('site_title')),
        'site_tagline' => trim(post_string('site_tagline')),
    ];

    if ($input['site_title'] === '') {
        $fieldErrors['site_title'] = 'Bitte geben Sie einen Website-Titel ein.';
    } elseif (mb_strlen($input['site_title'], 'UTF-8') > 120) {
        $fieldErrors['site_title'] = 'Der Website-Titel darf höchstens 120 Zeichen lang sein.';
    }

    if (mb_strlen($input['site_tagline'], 'UTF-8') > 250) {
        $fieldErrors['site_tagline'] = 'Die Kurzbeschreibung darf höchstens 250 Zeichen lang sein.';
    }

    if ($fieldErrors === []) {
        save_settings($input);
        flash('success', 'Die Einstellungen wurden gespeichert.');
        redirect('administrator/settings/');
    }

    $errors = array_values($fieldErrors);
    http_response_code(422);
}

$dbVersion = (string) db()->query('SELECT VERSION()')->fetchColumn();
$templateName = active_template();

$pageTitle = 'Einstellungen';
$topbarTitle = 'Einstellungen';
$activeNav = 'settings';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Einstellungen</h1>
        <p class="page-lead">Grundeinstellungen der Website.</p>
    </div>
</div>

<div class="two-col">
    <section class="panel" aria-labelledby="site-settings-title">
        <header class="panel-head">
            <h2 class="panel-title" id="site-settings-title">Website-Einstellungen</h2>
        </header>
        <div class="panel-body">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title">Die Einstellungen wurden nicht gespeichert:</p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('administrator/settings/')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="setting-title">Website-Titel <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['site_title']) ? ' is-invalid' : '' ?>" type="text"
                           id="setting-title" name="site_title" value="<?= e($input['site_title']) ?>" maxlength="120" required
                           <?= isset($fieldErrors['site_title']) ? 'aria-invalid="true" aria-describedby="setting-title-error"' : 'aria-describedby="setting-title-hint"' ?>>
                    <?php if (isset($fieldErrors['site_title'])): ?>
                        <p class="form-error" id="setting-title-error"><?= e($fieldErrors['site_title']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-title-hint">Erscheint im Browser-Titel und im Kopfbereich der öffentlichen Website.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="setting-tagline">Kurzbeschreibung</label>
                    <textarea class="form-control<?= isset($fieldErrors['site_tagline']) ? ' is-invalid' : '' ?>" id="setting-tagline"
                              name="site_tagline" rows="3" maxlength="250"
                              <?= isset($fieldErrors['site_tagline']) ? 'aria-invalid="true" aria-describedby="setting-tagline-error"' : 'aria-describedby="setting-tagline-hint"' ?>><?= e($input['site_tagline']) ?></textarea>
                    <?php if (isset($fieldErrors['site_tagline'])): ?>
                        <p class="form-error" id="setting-tagline-error"><?= e($fieldErrors['site_tagline']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-tagline-hint">Optional. Erscheint unter dem Website-Titel und als Beschreibung für Suchmaschinen.</p>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary">Einstellungen speichern</button>
            </form>
        </div>
    </section>

    <section class="panel panel--violet" aria-labelledby="system-title">
        <header class="panel-head">
            <h2 class="panel-title" id="system-title"><?= svg_icon('database', 17) ?>Systeminformationen</h2>
        </header>
        <div class="panel-body">
            <dl class="detail-list">
                <div><dt>Structura</dt><dd>Version <?= e(STRUCTURA_VERSION) ?></dd></div>
                <div><dt>Template</dt><dd><?= e($templateName) ?></dd></div>
                <div><dt>PHP</dt><dd>Version <?= e(PHP_VERSION) ?></dd></div>
                <div><dt>Datenbank</dt><dd><?= e($dbVersion) ?></dd></div>
                <div><dt>Konfiguration</dt><dd>includes/config.php</dd></div>
            </dl>
            <p class="panel-hint">Die Installationssperre ist aktiv, solange includes/config.php vorhanden ist.</p>
        </div>
    </section>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
