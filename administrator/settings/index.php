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
    'site_language' => $storedLanguage,
];
$fieldErrors = [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'site_title' => trim(post_string('site_title')),
        'site_tagline' => trim(post_string('site_tagline')),
        'site_logo' => trim(post_string('site_logo')),
        'site_language' => strtolower(trim(post_string('site_language', 'de'))),
    ];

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

$availableLogos = site_logo_available_images(site_logo_path());
$logoPreviewUrl = $input['site_logo'] !== '' ? site_logo_url_for($input['site_logo']) : '';
$dbVersion = (string) db()->query('SELECT VERSION()')->fetchColumn();
$templateName = active_template();
$logoTemplateHint = $templateName !== 'default' ? ' ' . t('settings.logo_template_hint', ['template' => $templateName]) : '';
$logoHint = t('settings.logo_hint') . $logoTemplateHint;
$logoEmptyHint = t('settings.logo_empty') . $logoTemplateHint;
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

            <form method="post" action="<?= e(url('administrator/settings/')) ?>" novalidate>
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
                    <label for="setting-logo"><?= e(t('settings.logo_label')) ?></label>
                    <select class="form-control<?= isset($fieldErrors['site_logo']) ? ' is-invalid' : '' ?>" id="setting-logo" name="site_logo" data-logo-select
                            <?= isset($fieldErrors['site_logo']) ? 'aria-invalid="true" aria-describedby="setting-logo-error"' : 'aria-describedby="setting-logo-hint"' ?>>
                        <option value=""><?= e(t('settings.logo_none')) ?></option>
                        <?php foreach ($availableLogos as $logoPath): ?>
                            <option value="<?= e($logoPath) ?>" data-logo-url="<?= e(site_logo_public_url($logoPath)) ?>"<?= $input['site_logo'] === $logoPath ? ' selected' : '' ?>><?= e($logoPath) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($fieldErrors['site_logo'])): ?>
                        <p class="form-error" id="setting-logo-error"><?= e($fieldErrors['site_logo']) ?></p>
                    <?php elseif ($availableLogos === []): ?>
                        <p class="form-hint" id="setting-logo-hint"><?= e($logoEmptyHint) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="setting-logo-hint"><?= e($logoHint) ?></p>
                    <?php endif; ?>
                    <div class="logo-preview" data-logo-preview<?= $logoPreviewUrl === '' ? ' hidden' : '' ?>>
                        <p class="logo-preview-label"><?= e(t('settings.logo_preview')) ?></p>
                        <div class="logo-preview-frame">
                            <img<?= $logoPreviewUrl !== '' ? ' src="' . e($logoPreviewUrl) . '"' : '' ?> alt="" data-logo-preview-image>
                        </div>
                    </div>
                </div>
                <div class="form-group">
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
                <button type="submit" class="btn btn-primary"><?= e(t('settings.submit')) ?></button>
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
