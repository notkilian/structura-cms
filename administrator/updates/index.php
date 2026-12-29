<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$error = null;
$uploadLimit = upgrade_upload_limit_bytes();
$uploadLimitLabel = upgrade_format_bytes($uploadLimit);
$reader = StructuraUpgradeZip::activeReader();
$readerLabels = [
    'zip' => t('updates.reader_zip'),
    'zlib' => t('updates.reader_zlib'),
    'none' => t('updates.reader_none'),
];
$readerLabel = $readerLabels[$reader] ?? t('updates.reader_none');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Bei Überschreiten von post_max_size sind $_POST und $_FILES leer.
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMax = upgrade_ini_bytes((string) ini_get('post_max_size'));
    if ($_POST === [] && $_FILES === [] && $postMax > 0 && $contentLength > $postMax) {
        http_response_code(422);
        $error = t('updates.error_too_large', ['size' => $uploadLimitLabel]);
    } else {
        verify_csrf();

        $file = $_FILES['package'] ?? null;
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            http_response_code(422);
            $error = t('updates.error_no_file');
        } else {
            $uploadError = (int) $file['error'];
            $originalName = is_string($file['name'] ?? null) ? $file['name'] : '';

            if ($uploadError === UPLOAD_ERR_NO_FILE) {
                http_response_code(422);
                $error = t('updates.error_no_file');
            } elseif ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                http_response_code(422);
                $error = t('updates.error_too_large', ['size' => $uploadLimitLabel]);
            } elseif ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
                http_response_code(422);
                $error = t('updates.error_upload');
            } elseif (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'zip') {
                http_response_code(422);
                $error = t('updates.error_not_zip');
            } else {
                try {
                    $result = upgrade_install_package((string) $file['tmp_name']);
                    $message = $result['same_version']
                        ? t('updates.flash_same_version', ['version' => $result['version']])
                        : t('updates.flash_success', ['version' => $result['version']]);
                    $migrationCount = count($result['migrations']);
                    if ($migrationCount > 0) {
                        $message .= ' ' . t_plural('updates.flash_migrations', $migrationCount);
                    }
                    flash('success', $message);
                    redirect('administrator/updates/');
                } catch (RuntimeException $exception) {
                    http_response_code(422);
                    $error = $exception->getMessage();
                } catch (Throwable) {
                    http_response_code(422);
                    $error = t('updates.error_unexpected');
                }
            }
        }
    }
}

$migrations = applied_migrations();

$pageTitle = t('nav.updates');
$topbarTitle = t('nav.updates');
$activeNav = 'updates';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('nav.updates')) ?></h1>
        <p class="page-lead"><?= e(t('updates.lead')) ?></p>
    </div>
</div>

<?php if ($error !== null): ?>
    <div class="flash-stack">
        <div class="alert alert-error" role="alert">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e($error) ?></p>
        </div>
    </div>
<?php elseif ($reader === 'none'): ?>
    <div class="flash-stack">
        <div class="alert alert-error" role="alert">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('updates.error_zip_extension')) ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="two-col">
    <section class="panel" aria-labelledby="upgrade-package-title">
        <header class="panel-head">
            <h2 class="panel-title" id="upgrade-package-title"><?= svg_icon('upload', 17) ?><?= e(t('updates.package_title')) ?></h2>
        </header>
        <div class="panel-body">
            <form method="post" action="<?= e(url('administrator/updates/')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-group form-group--last">
                    <label for="upgrade-package"><?= e(t('updates.package_label')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control upgrade-file" type="file" id="upgrade-package" name="package" accept=".zip,application/zip" required
                           aria-describedby="upgrade-package-hint"<?= $error !== null ? ' aria-invalid="true"' : '' ?>>
                    <p class="form-hint" id="upgrade-package-hint"><?= e(t('updates.limit_hint', ['size' => $uploadLimitLabel])) ?> <?= e(t('updates.package_hint')) ?></p>
                </div>
                <button type="submit" class="btn btn-primary upgrade-submit">
                    <?= svg_icon('upload', 16) ?><?= e(t('updates.submit')) ?>
                </button>
            </form>
        </div>
        <div class="panel-note">
            <?= svg_icon('alert', 16) ?>
            <span><?= e(t('updates.backup_warning')) ?></span>
        </div>
    </section>

    <div class="dash-side">
        <section class="panel panel--teal" aria-labelledby="upgrade-system-title">
            <header class="panel-head">
                <h2 class="panel-title" id="upgrade-system-title"><?= svg_icon('updates', 17) ?><?= e(t('updates.system_title')) ?></h2>
            </header>
            <div class="panel-body">
                <dl class="detail-list">
                    <div><dt><?= e(t('updates.sys_version')) ?></dt><dd><?= e(t('common.version', ['version' => STRUCTURA_VERSION])) ?></dd></div>
                    <div><dt><?= e(t('updates.sys_upload')) ?></dt><dd><?= e($uploadLimitLabel) ?></dd></div>
                    <div><dt><?= e(t('updates.sys_reader')) ?></dt><dd><?= e($readerLabel) ?></dd></div>
                </dl>
                <p class="panel-hint"><?= e(t('updates.format_preserved')) ?></p>
            </div>
        </section>

        <section class="panel panel--violet" aria-labelledby="upgrade-format-title">
            <header class="panel-head">
                <h2 class="panel-title" id="upgrade-format-title"><?= svg_icon('globe', 17) ?><?= e(t('updates.format_title')) ?></h2>
            </header>
            <div class="panel-body">
                <p class="updates-intro"><?= e(t('updates.format_intro')) ?></p>
                <ul class="updates-list">
                    <li><?= e(t('updates.format_manifest')) ?></li>
                    <li><?= e(t('updates.format_core')) ?></li>
                    <li><?= e(t('updates.format_migrations')) ?></li>
                </ul>
            </div>
        </section>
    </div>
</div>

<section class="panel updates-section" aria-labelledby="upgrade-migrations-title">
    <header class="panel-head">
        <h2 class="panel-title" id="upgrade-migrations-title"><?= svg_icon('database', 17) ?><?= e(t('updates.migrations_title')) ?></h2>
    </header>
    <p class="panel-hint updates-migrations-hint"><?= e(t('updates.migrations_hint')) ?></p>
    <?php if ($migrations === []): ?>
        <div class="empty-state">
            <?= svg_icon('database', 26) ?>
            <p><?= e(t('updates.migrations_none')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table updates-table">
                <thead>
                    <tr>
                        <th><?= e(t('updates.col_file')) ?></th>
                        <th><?= e(t('updates.col_applied')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($migrations as $migration): ?>
                        <tr>
                            <td><code class="updates-code"><?= e($migration['filename']) ?></code></td>
                            <td class="cell-muted" data-label="<?= e(t('updates.col_applied')) ?>"><?= e(format_date($migration['applied_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
