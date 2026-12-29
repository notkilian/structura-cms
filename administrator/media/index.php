<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

// _init.php erzwingt die Anmeldung. Der Dateibrowser steht allen angemeldeten
// Benutzern zur Verfügung; der Logo-Auswahlmodus gehört zu den Einstellungen
// und bleibt Administratoren vorbehalten.
$selectMode = query_string('select') === 'logo' && is_admin_user();
$relativePath = query_string('path');
$realDir = media_resolve_directory($relativePath);
if ($realDir === null) {
    abort_request(400, t('media.title'), t('media.error_folder_invalid'));
}
$relativePath = media_relative_from_real($realDir);

// Relativer Seitenpfad (ohne Basis-Pfad) für Redirects und url()-Ausgaben.
$mediaPath = static function (string $path = '', bool $select = false): string {
    $query = [];
    if ($select) {
        $query[] = 'select=logo';
    }
    if ($path !== '') {
        $query[] = 'path=' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    return 'administrator/media/' . ($query === [] ? '' : '?' . implode('&', $query));
};

// Redakteure landen bei ?select=logo im normalen Dateibrowser desselben Ordners.
if (!$selectMode && query_string('select') === 'logo') {
    redirect($mediaPath($relativePath, false));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $action = post_string('action');
    try {
        switch ($action) {
            case 'create_folder':
                $folderName = media_create_folder($relativePath, post_string('folder_name'));
                flash('success', t('media.flash_folder_created', ['name' => $folderName]));
                break;
            case 'upload':
                $uploaded = media_upload_files($relativePath, $_FILES['files'] ?? null);
                flash('success', t('media.flash_uploaded', ['count' => count($uploaded)]));
                break;
            case 'pack':
                $selectedItems = $_POST['items'] ?? [];
                $archivePath = media_create_zip(
                    $relativePath,
                    is_array($selectedItems) ? $selectedItems : [],
                    post_string('archive_name')
                );
                flash('success', t('media.flash_packed', ['name' => basename($archivePath)]));
                break;
            case 'extract':
                $archiveName = post_string('archive');
                $result = media_extract_zip($relativePath, $archiveName);
                flash('success', t('media.flash_extracted', ['name' => $archiveName, 'count' => $result['files']]));
                break;
            default:
                throw new RuntimeException(t('media.error_action_invalid'));
        }
    } catch (RuntimeException $exception) {
        flash('error', $exception->getMessage());
    } catch (Throwable $exception) {
        error_log('[Structura] ' . $exception->getMessage());
        flash('error', t('media.error_unexpected'));
    }
    redirect($mediaPath($relativePath, $selectMode));
}

$listing = media_list_directory($relativePath);
$hasItems = $listing['directories'] !== [] || $listing['files'] !== [];

$parentPath = null;
if ($relativePath !== '') {
    $parentPath = str_contains($relativePath, '/') ? substr($relativePath, 0, (int) strrpos($relativePath, '/')) : '';
}

$breadcrumbs = [['name' => t('media.root'), 'path' => '']];
$crumbPath = '';
foreach ($relativePath === '' ? [] : explode('/', $relativePath) as $segment) {
    $crumbPath = $crumbPath === '' ? $segment : $crumbPath . '/' . $segment;
    $breadcrumbs[] = ['name' => $segment, 'path' => $crumbPath];
}

$uploadLimitLabel = upgrade_format_bytes(media_upload_limit_bytes());
$uploadExtensions = implode(', ', array_map('strtoupper', MEDIA_ALLOWED_UPLOAD_EXTENSIONS));
$pageTitle = $selectMode ? t('media.picker_title') : t('media.title');
$topbarTitle = $pageTitle;
$activeNav = 'media';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e($pageTitle) ?></h1>
        <p class="page-lead"><?= e($selectMode ? t('media.picker_lead') : t('media.lead')) ?></p>
    </div>
    <?php if ($selectMode): ?>
        <div class="page-actions">
            <a class="btn btn-secondary" href="<?= e(url('administrator/settings/?logo=')) ?>"><?= svg_icon('x', 15) ?><?= e(t('media.pick_none')) ?></a>
            <a class="btn btn-secondary" href="<?= e(url('administrator/settings/')) ?>"><?= svg_icon('arrow-left', 15) ?><?= e(t('media.back_to_settings')) ?></a>
        </div>
    <?php endif; ?>
</div>

<section class="panel" aria-labelledby="media-tools-title">
    <header class="panel-head">
        <h2 class="panel-title" id="media-tools-title"><?= svg_icon('folder', 17) ?><?= e(t('media.tools_title')) ?></h2>
    </header>
    <div class="panel-body">
        <div class="media-tools">
            <form class="media-tool" method="post" action="<?= e(url($mediaPath($relativePath, $selectMode))) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_folder">
                <label for="media-folder-name"><?= e(t('media.create_folder_label')) ?></label>
                <div class="media-tool-row">
                    <input class="form-control" type="text" id="media-folder-name" name="folder_name" maxlength="200" required
                           placeholder="<?= e(t('media.create_folder_placeholder')) ?>">
                    <button type="submit" class="btn btn-secondary"><?= svg_icon('plus', 15) ?><?= e(t('media.create_folder_submit')) ?></button>
                </div>
            </form>

            <form class="media-tool media-tool--upload" method="post" action="<?= e(url($mediaPath($relativePath, $selectMode))) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">
                <label for="media-upload-files"><?= e(t('media.upload_label')) ?></label>
                <div class="media-tool-row">
                    <input class="form-control media-file-input" type="file" id="media-upload-files" name="files[]" multiple required>
                    <button type="submit" class="btn btn-secondary"><?= svg_icon('upload', 15) ?><?= e(t('media.upload_submit')) ?></button>
                </div>
                <p class="form-hint"><?= e(t('media.upload_hint', ['extensions' => $uploadExtensions, 'size' => $uploadLimitLabel])) ?></p>
            </form>

            <form class="media-tool" id="media-pack-form" method="post" action="<?= e(url($mediaPath($relativePath, $selectMode))) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pack">
                <label for="media-archive-name"><?= e(t('media.pack_label')) ?></label>
                <div class="media-tool-row">
                    <input class="form-control" type="text" id="media-archive-name" name="archive_name" maxlength="200"
                           placeholder="<?= e(t('media.pack_placeholder')) ?>">
                    <button type="submit" class="btn btn-secondary"><?= svg_icon('archive', 15) ?><?= e(t('media.pack_submit')) ?></button>
                </div>
                <p class="form-hint"><?= e(t('media.pack_hint')) ?></p>
            </form>
        </div>
    </div>
</section>

<section class="panel media-panel" aria-labelledby="media-list-title">
    <header class="panel-head">
        <h2 class="panel-title" id="media-list-title"><?= svg_icon('image', 17) ?><?= e(t('media.current_folder')) ?></h2>
    </header>
    <div class="media-breadcrumb-bar">
        <nav class="media-breadcrumb" aria-label="<?= e(t('media.breadcrumb_aria')) ?>">
            <ol class="media-breadcrumb-list">
                <?php foreach ($breadcrumbs as $index => $crumb): ?>
                    <li>
                        <?php if ($index === count($breadcrumbs) - 1): ?>
                            <span class="media-crumb is-current" aria-current="page"><?= e($crumb['name']) ?></span>
                        <?php else: ?>
                            <a class="media-crumb" href="<?= e(url($mediaPath($crumb['path'], $selectMode))) ?>"><?= e($crumb['name']) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php if ($parentPath !== null): ?>
                <a class="media-up" href="<?= e(url($mediaPath($parentPath, $selectMode))) ?>"><?= svg_icon('arrow-left', 14) ?><?= e(t('media.up')) ?></a>
            <?php endif; ?>
        </nav>
        <p class="form-hint media-extract-note"><?= e(t('media.extract_note')) ?></p>
    </div>

    <?php if (!$hasItems): ?>
        <div class="empty-state">
            <?= svg_icon('folder', 26) ?>
            <p><?= e(t('media.empty')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table media-table">
                <thead>
                    <tr>
                        <th class="media-col-check">
                            <span class="sr-only"><?= e(t('media.col_select')) ?></span>
                            <input type="checkbox" data-media-select-all aria-label="<?= e(t('media.select_all')) ?>">
                        </th>
                        <th><?= e(t('media.col_name')) ?></th>
                        <th><?= e(t('media.col_size')) ?></th>
                        <th><?= e(t('media.col_modified')) ?></th>
                        <th class="col-actions"><?= e(t('media.col_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listing['directories'] as $directory): ?>
                        <tr>
                            <td class="media-col-check">
                                <input type="checkbox" name="items[]" value="<?= e($directory['name']) ?>" form="media-pack-form" aria-label="<?= e($directory['name']) ?>">
                            </td>
                            <td>
                                <a class="media-item-name media-item-name--folder" href="<?= e(url($mediaPath($directory['path'], $selectMode))) ?>">
                                    <span class="media-file-icon"><?= svg_icon('folder', 18) ?></span>
                                    <span><?= e($directory['name']) ?></span>
                                </a>
                            </td>
                            <td class="cell-muted">–</td>
                            <td class="cell-muted">–</td>
                            <td class="col-actions"></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($listing['files'] as $file): ?>
                        <tr>
                            <td class="media-col-check">
                                <input type="checkbox" name="items[]" value="<?= e($file['name']) ?>" form="media-pack-form" aria-label="<?= e($file['name']) ?>">
                            </td>
                            <td>
                                <div class="media-file">
                                    <?php if ($file['is_image']): ?>
                                        <img class="media-thumb" src="<?= e($file['url']) ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <span class="media-file-icon"><?= svg_icon($file['is_archive'] ? 'archive' : 'file', 18) ?></span>
                                    <?php endif; ?>
                                    <a class="media-item-name" href="<?= e($file['url']) ?>" target="_blank" rel="noopener"><?= e($file['name']) ?></a>
                                </div>
                            </td>
                            <td class="cell-muted"><?= e(upgrade_format_bytes($file['size'])) ?></td>
                            <td class="cell-muted"><?= e($file['modified'] > 0 ? format_date(date('Y-m-d H:i:s', $file['modified'])) : '–') ?></td>
                            <td class="col-actions">
                                <div class="media-actions">
                                    <?php if ($selectMode && $file['is_image']): ?>
                                        <a class="btn btn-primary btn-sm" href="<?= e(url('administrator/settings/?logo=' . implode('/', array_map('rawurlencode', explode('/', $file['path']))))) ?>">
                                            <?= svg_icon('check', 14) ?><?= e(t('media.pick_image')) ?>
                                        </a>
                                    <?php elseif ($selectMode): ?>
                                        <span class="cell-muted"><?= e(t('media.not_image')) ?></span>
                                    <?php endif; ?>
                                    <?php if ($file['is_archive']): ?>
                                        <form class="media-inline-form" method="post" action="<?= e(url($mediaPath($relativePath, $selectMode))) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="extract">
                                            <input type="hidden" name="archive" value="<?= e($file['name']) ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm"><?= svg_icon('archive', 14) ?><?= e(t('media.extract_submit')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
