<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/**
 * Gemeinsames Kategorieformular für "Neue Kategorie" und "Kategorie bearbeiten".
 *
 * Erwartet:
 * - string $formAction
 * - array $input        (name, slug)
 * - list<string> $errors
 * - array<string, string> $fieldErrors
 * - array<string, mixed>|null $category   (null beim Erstellen)
 */
$isEdit = isset($category) && is_array($category);
$fieldErrors = $fieldErrors ?? [];
$errors = $errors ?? [];
$nameError = $fieldErrors['name'] ?? null;
$slugError = $fieldErrors['slug'] ?? null;
$postCount = $isEdit ? category_post_count((int) $category['id']) : 0;
?>
<form class="category-form" method="post" action="<?= e($formAction) ?>" novalidate<?= $isEdit ? '' : ' data-slug-autofill data-slug-max="' . CATEGORY_SLUG_MAX . '"' ?>>
    <?= csrf_field() ?>
    <div class="two-col">
        <section class="panel" aria-labelledby="category-form-title">
            <header class="panel-head">
                <h2 class="panel-title" id="category-form-title"><?= e($isEdit ? t('categories.edit_title') : t('categories.new_category')) ?></h2>
            </header>
            <div class="panel-body">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-error" role="alert">
                        <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                        <div class="alert-body">
                            <p class="alert-title"><?= e(t($isEdit ? 'categories.error_save_title' : 'categories.error_create_title')) ?></p>
                            <ul class="error-list">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="category-name"><?= e(t('categories.field_name')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input
                        class="form-control<?= $nameError !== null ? ' is-invalid' : '' ?>"
                        type="text" id="category-name" name="name"
                        value="<?= e($input['name']) ?>"
                        maxlength="<?= CATEGORY_NAME_MAX ?>" required autocomplete="off"
                        data-slug-source
                        <?= $nameError !== null ? 'aria-invalid="true" aria-describedby="category-name-error"' : 'aria-describedby="category-name-hint"' ?>
                    >
                    <?php if ($nameError !== null): ?>
                        <p class="form-error" id="category-name-error"><?= e($nameError) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="category-name-hint"><?= e(t('categories.name_hint', ['max' => CATEGORY_NAME_MAX])) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group form-group--last">
                    <label for="category-slug"><?= e(t('categories.field_slug')) ?></label>
                    <div class="input-group<?= $slugError !== null ? ' is-invalid' : '' ?>">
                        <span class="input-prefix"><?= e(url('kategorie/')) ?></span>
                        <input
                            class="form-control" type="text" id="category-slug" name="slug"
                            value="<?= e($input['slug']) ?>"
                            maxlength="<?= CATEGORY_SLUG_MAX ?>" autocomplete="off" spellcheck="false"
                            placeholder="<?= e(t('categories.slug_placeholder')) ?>"
                            data-slug-target
                            <?= $slugError !== null ? 'aria-invalid="true" aria-describedby="category-slug-error"' : 'aria-describedby="category-slug-hint"' ?>
                        >
                    </div>
                    <?php if ($slugError !== null): ?>
                        <p class="form-error" id="category-slug-error"><?= e($slugError) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="category-slug-hint"><?= e(t('categories.slug_hint')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">
                        <?= svg_icon($isEdit ? 'check' : 'plus', 16) ?><?= e($isEdit ? t('categories.save_submit') : t('categories.create_submit')) ?>
                    </button>
                    <a class="btn btn-secondary btn-block" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('common.cancel')) ?></a>
                </div>
            </div>
        </section>

        <div class="dash-side">
            <section class="panel panel--violet" aria-labelledby="category-info-title">
                <header class="panel-head">
                    <h2 class="panel-title" id="category-info-title"><?= svg_icon('categories', 17) ?><?= e(t('categories.info_title')) ?></h2>
                </header>
                <div class="panel-body">
                    <p class="panel-hint"><?= e(t('categories.info_text')) ?></p>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="panel" aria-labelledby="category-data-title">
                    <header class="panel-head">
                        <h2 class="panel-title" id="category-data-title"><?= e(t('categories.data_title')) ?></h2>
                    </header>
                    <div class="panel-body">
                        <dl class="detail-list detail-list--compact">
                            <div><dt><?= e(t('categories.created_at')) ?></dt><dd><?= e(format_date((string) $category['created_at'])) ?></dd></div>
                            <div><dt><?= e(t('categories.changed_at')) ?></dt><dd><?= e(format_date((string) $category['updated_at'])) ?></dd></div>
                            <div><dt><?= e(t('categories.field_id')) ?></dt><dd><?= (int) $category['id'] ?></dd></div>
                            <div><dt><?= e(t('categories.col_posts')) ?></dt><dd><?= e(t_plural('posts.count', $postCount)) ?></dd></div>
                        </dl>
                        <a class="btn btn-secondary btn-sm btn-block category-side-action" href="<?= e(category_url($category)) ?>" target="_blank" rel="noopener">
                            <?= svg_icon('eye', 16) ?><?= e(t('categories.view_category')) ?>
                        </a>
                        <a class="btn btn-secondary btn-sm btn-block category-side-action" href="<?= e(url('administrator/posts/?category=' . (int) $category['id'])) ?>">
                            <?= svg_icon('posts', 16) ?><?= e(t('categories.view_posts')) ?>
                        </a>
                        <a class="link-action link-action--danger editor-delete-link" href="<?= e(url('administrator/categories/delete.php?id=' . (int) $category['id'])) ?>">
                            <?= svg_icon('trash', 15) ?><?= e(t('categories.delete_title')) ?>
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</form>
