<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$storedLanguage = setting('site_language', 'de');
if (!is_valid_language($storedLanguage)) {
    $storedLanguage = 'de';
}

$input = [
    'site_title' => setting('site_title', 'Structura'),
    'site_tagline' => setting('site_tagline', ''),
    'site_logo' => site_logo_path(),
    'site_show_title' => site_show_title_enabled() ? '1' : '0',
    'site_language' => $storedLanguage,
];
$fieldErrors = [];
$errors = [];
$logoPicked = false;

// Rückgabe aus dem Dateibrowser: ?logo=<relativer Pfad> bzw. ?logo= (kein Logo).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && array_key_exists('logo', $_GET) && is_string($_GET['logo'])) {
    $requestedLogo = trim($_GET['logo']);
    if ($requestedLogo === '' || site_logo_is_allowed($requestedLogo)) {
        $input['site_logo'] = $requestedLogo;
        $logoPicked = $requestedLogo !== '';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'site_title' => trim(post_string('site_title')),
        'site_tagline' => trim(post_string('site_tagline')),
        'site_logo' => trim(post_string('site_logo')),
        // Fehlt das Feld (z. B. bei einem älteren Formular), bleibt die bisherige Einstellung erhalten.
        'site_show_title' => array_key_exists('site_show_title', $_POST) ? post_string('site_show_title') : (site_show_title_enabled() ? '1' : '0'),
        'site_language' => strtolower(trim(post_string('site_language', 'de'))),
    ];
    if (post_string('site_logo_remove') === '1') {
        $input['site_logo'] = '';
    }

    if ($input['site_title'] === '') {
        $fieldErrors['site_title'] = t('settings.error_title_required');
    } elseif (mb_strlen($input['site_title'], 'UTF-8') > 120) {
        $fieldErrors['site_title'] = t('settings.error_title_long');
    }

    if (mb_strlen($input['site_tagline'], 'UTF-8') > 250) {
        $fieldErrors['site_tagline'] = t('settings.error_tagline_long');
    }

    if ($input['site_logo'] !== '' && !site_logo_is_allowed($input['site_logo'])) {
        $fieldErrors['site_logo'] = t('settings.error_logo_invalid');
    }

    if (!in_array($input['site_show_title'], ['1', '0'], true)) {
        $fieldErrors['site_show_title'] = t('settings.error_show_title_invalid');
    }

    if (!is_valid_language($input['site_language'])) {
        $fieldErrors['site_language'] = t('settings.error_language_invalid');
    }

    if ($fieldErrors === []) {
        save_settings($input);
        // Ohne eigene Sprachwahl folgt die Oberfläche der neuen Website-Sprache.
        current_language(true);
        flash('success', t('flash.settings_saved'));
        redirect('administrator/settings/');
    }

    $errors = array_values($fieldErrors);
    http_response_code(422);
}

$logoPreviewUrl = $input['site_logo'] !== '' ? site_logo_url_for($input['site_logo']) : '';
$dbVersion = (string) db()->query('SELECT VERSION()')->fetchColumn();
$templateName = active_template();
$logoTemplateHint = $templateName !== 'default' ? ' ' . t('settings.logo_template_hint', ['template' => $templateName]) : '';
$logoHint = t('settings.logo_hint') . $logoTemplateHint;
$languages = available_languages();

$pageTitle = t('settings.title');
$topbarTitle = t('settings.title');
$activeNav = 'settings';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('settings.title')) ?></h1>
        <p class="page-lead"><?= e(t('settings.lead')) ?></p>
    </div>
    <div class="page-actions">
        <button type="submit" form="settings-form" class="btn btn-primary"><?= svg_icon('check', 15) ?><?= e(t('settings.submit')) ?></button>
    </div>
</div>

<div class="two-col">
    <section class="panel" aria-labelledby="site-settings-title">
        <header class="panel-head">
            <h2 class="panel-title" id="site-settings-title"><?= e(t('settings.site_title_panel')) ?></h2>
        </header>
        <div class="panel-body">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title"><?= e(t('settings.error_title')) ?></p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form id="settings-form" method="post" action="<?= e(url('administrator/settings/')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="setting-title"><?= e(t('settings.site_title_label')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['site_title']) ? ' is-invalid' : '' ?>" type="text"
                           id="setting-title" name="site_title" value="<?= e($input['site_title']) ?>" maxlength="120" required
                           <?= isset($fieldErrors['site_title']) ? 'aria-invalid="true" aria-describedby="setting-title-error"' : 'aria-describedby="setting-title-hint"' ?>>
                    <?php if (isset($fieldErrors['site_title'])): ?>
                        <p class="form-error" id="setting-title-error"><?= e($fieldErrors['site_title']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-title-hint"><?= e(t('settings.site_title_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="setting-tagline"><?= e(t('settings.tagline_label')) ?></label>
                    <textarea class="form-control<?= isset($fieldErrors['site_tagline']) ? ' is-invalid' : '' ?>" id="setting-tagline"
                              name="site_tagline" rows="3" maxlength="250"
                              <?= isset($fieldErrors['site_tagline']) ? 'aria-invalid="true" aria-describedby="setting-tagline-error"' : 'aria-describedby="setting-tagline-hint"' ?>><?= e($input['site_tagline']) ?></textarea>
                    <?php if (isset($fieldErrors['site_tagline'])): ?>
                        <p class="form-error" id="setting-tagline-error"><?= e($fieldErrors['site_tagline']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-tagline-hint"><?= e(t('settings.tagline_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <span class="field-label" id="setting-logo-label"><?= e(t('settings.logo_label')) ?></span>
                    <input type="hidden" id="setting-logo" name="site_logo" value="<?= e($input['site_logo']) ?>">
                    <div class="logo-field" role="group" aria-labelledby="setting-logo-label">
                        <div class="logo-preview" data-logo-preview<?= $logoPreviewUrl === '' ? ' hidden' : '' ?>>
                            <p class="logo-preview-label"><?= e(t('settings.logo_preview')) ?></p>
                            <div class="logo-preview-frame">
                                <img<?= $logoPreviewUrl !== '' ? ' src="' . e($logoPreviewUrl) . '"' : '' ?> alt="">
                            </div>
                        </div>
                        <div class="logo-field-body">
                            <p class="logo-field-path<?= $input['site_logo'] === '' ? ' is-empty' : '' ?>"><?= e($input['site_logo'] !== '' ? $input['site_logo'] : t('settings.logo_none')) ?></p>
                            <div class="logo-field-actions">
                                <a class="btn btn-secondary" href="<?= e(url('administrator/media/?select=logo')) ?>"><?= svg_icon('folder', 15) ?><?= e(t('settings.logo_choose')) ?></a>
                            </div>
                            <?php if ($input['site_logo'] !== ''): ?>
                                <label class="logo-remove" for="setting-logo-remove">
                                    <input type="checkbox" id="setting-logo-remove" name="site_logo_remove" value="1">
                                    <span><?= e(t('settings.logo_remove')) ?></span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (isset($fieldErrors['site_logo'])): ?>
                        <p class="form-error" id="setting-logo-error"><?= e($fieldErrors['site_logo']) ?></p>
                    <?php else: ?>
                        <?php if ($logoPicked): ?>
                            <p class="form-hint form-hint--success" id="setting-logo-picked"><?= e(t('settings.logo_selected_hint')) ?></p>
                        <?php endif; ?>
                        <p class="form-hint" id="setting-logo-hint"><?= e($logoHint) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="setting-show-title"><?= e(t('settings.show_title_label')) ?></label>
                    <select class="form-control<?= isset($fieldErrors['site_show_title']) ? ' is-invalid' : '' ?>" id="setting-show-title" name="site_show_title"
                            <?= isset($fieldErrors['site_show_title']) ? 'aria-invalid="true" aria-describedby="setting-show-title-error"' : 'aria-describedby="setting-show-title-hint"' ?>>
                        <option value="1"<?= $input['site_show_title'] === '1' ? ' selected' : '' ?>><?= e(t('settings.show_title_yes')) ?></option>
                        <option value="0"<?= $input['site_show_title'] === '0' ? ' selected' : '' ?>><?= e(t('settings.show_title_no')) ?></option>
                    </select>
                    <?php if (isset($fieldErrors['site_show_title'])): ?>
                        <p class="form-error" id="setting-show-title-error"><?= e($fieldErrors['site_show_title']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-show-title-hint"><?= e(t('settings.show_title_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group form-group--last">
                    <label for="setting-language"><?= e(t('settings.language_label')) ?></label>
                    <select class="form-control<?= isset($fieldErrors['site_language']) ? ' is-invalid' : '' ?>" id="setting-language" name="site_language"
                            <?= isset($fieldErrors['site_language']) ? 'aria-invalid="true" aria-describedby="setting-language-error"' : 'aria-describedby="setting-language-hint"' ?>>
                        <?php foreach ($languages as $code => $meta): ?>
                            <option value="<?= e($code) ?>"<?= $input['site_language'] === $code ? ' selected' : '' ?> lang="<?= e((string) ($meta['html_lang'] ?? $code)) ?>"><?= e((string) ($meta['name'] ?? strtoupper($code))) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($fieldErrors['site_language'])): ?>
                        <p class="form-error" id="setting-language-error"><?= e($fieldErrors['site_language']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-language-hint"><?= e(t('settings.language_hint')) ?></p>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <section class="panel panel--violet" aria-labelledby="system-title">
        <header class="panel-head">
            <h2 class="panel-title" id="system-title"><?= svg_icon('database', 17) ?><?= e(t('settings.system_title')) ?></h2>
        </header>
        <div class="panel-body">
            <dl class="detail-list">
                <div><dt><?= e(t('settings.sys_version')) ?></dt><dd><?= e(t('common.version', ['version' => STRUCTURA_VERSION])) ?></dd></div>
                <div><dt><?= e(t('settings.sys_template')) ?></dt><dd><?= e($templateName) ?></dd></div>
                <div><dt><?= e(t('settings.sys_php')) ?></dt><dd><?= e(t('common.version', ['version' => PHP_VERSION])) ?></dd></div>
                <div><dt><?= e(t('settings.sys_db')) ?></dt><dd><?= e($dbVersion) ?></dd></div>
                <div><dt><?= e(t('settings.sys_config')) ?></dt><dd>includes/config.php</dd></div>
            </dl>
            <p class="panel-hint"><?= e(t('settings.sys_hint')) ?></p>
        </div>
    </section>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
