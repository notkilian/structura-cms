<?php
declare(strict_types=1);

if (!defined('STRUCTURA_ROOT')) {
    http_response_code(403);
    exit;
}

/**
 * Gemeinsames Beitragsformular für "Neuer Beitrag" und "Beitrag bearbeiten".
 *
 * Erwartet:
 * - string $formAction
 * - array $input        (title, slug, content, published)
 * - list<string> $errors
 * - array<string, string> $fieldErrors
 * - array<string, mixed>|null $post   (null beim Erstellen)
 */
$isEdit = isset($post) && is_array($post);
$fieldErrors = $fieldErrors ?? [];
$errors = $errors ?? [];
$categories = isset($categories) && is_array($categories) ? $categories : [];
$titleError = $fieldErrors['title'] ?? null;
$slugError = $fieldErrors['slug'] ?? null;
$contentError = $fieldErrors['content'] ?? null;
$statusError = $fieldErrors['published'] ?? null;
$categoryError = $fieldErrors['category_id'] ?? null;
$selectedCategory = (string) ($input['category_id'] ?? '');
?>
<form class="post-form" method="post" action="<?= e($formAction) ?>" novalidate<?= $isEdit ? '' : ' data-slug-autofill data-slug-max="' . POST_SLUG_MAX . '"' ?>>
    <?= csrf_field() ?>
    <div class="editor-layout">
        <div class="editor-main">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title"><?= e(t('form.review')) ?></p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-body">
                    <div class="form-group">
                        <label for="post-title"><?= e(t('form.title')) ?> <span class="req" aria-hidden="true">*</span></label>
                        <input
                            class="form-control<?= $titleError !== null ? ' is-invalid' : '' ?>"
                            type="text" id="post-title" name="title"
                            value="<?= e($input['title']) ?>"
                            maxlength="<?= POST_TITLE_MAX ?>" required autocomplete="off"
                            data-slug-source
                            <?= $titleError !== null ? 'aria-invalid="true" aria-describedby="post-title-error"' : 'aria-describedby="post-title-hint"' ?>
                        >
                        <?php if ($titleError !== null): ?>
                            <p class="form-error" id="post-title-error"><?= e($titleError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-title-hint"><?= e(t('form.title_hint', ['max' => POST_TITLE_MAX])) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="post-slug"><?= e(t('form.slug')) ?></label>
                        <div class="input-group<?= $slugError !== null ? ' is-invalid' : '' ?>">
                            <span class="input-prefix"><?= e(url('beitrag/')) ?></span>
                            <input
                                class="form-control" type="text" id="post-slug" name="slug"
                                value="<?= e($input['slug']) ?>"
                                maxlength="<?= POST_SLUG_MAX ?>" autocomplete="off" spellcheck="false"
                                placeholder="<?= e(t('form.slug_placeholder')) ?>"
                                data-slug-target
                                <?= $slugError !== null ? 'aria-invalid="true" aria-describedby="post-slug-error"' : 'aria-describedby="post-slug-hint"' ?>
                            >
                        </div>
                        <?php if ($slugError !== null): ?>
                            <p class="form-error" id="post-slug-error"><?= e($slugError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-slug-hint"><?= e(t('form.slug_hint')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group form-group--last">
                        <label for="post-content"><?= e(t('form.content')) ?></label>
                        <textarea
                            class="form-control textarea-content<?= $contentError !== null ? ' is-invalid' : '' ?>"
                            id="post-content" name="content" rows="18" spellcheck="true"
                            <?= $contentError !== null ? 'aria-invalid="true" aria-describedby="post-content-error"' : 'aria-describedby="post-content-hint"' ?>
                        ><?= e($input['content']) ?></textarea>
                        <?php if ($contentError !== null): ?>
                            <p class="form-error" id="post-content-error"><?= e($contentError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-content-hint"><?= e(t('form.content_hint')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="editor-side">
            <section class="panel">
                <header class="panel-head">
                    <h2 class="panel-title"><?= e(t('form.category')) ?></h2>
                    <a class="panel-link" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('form.category_manage')) ?></a>
                </header>
                <div class="panel-body">
                    <div class="form-group form-group--last">
                        <label class="sr-only" for="post-category"><?= e(t('form.category')) ?></label>
                        <select
                            class="form-control<?= $categoryError !== null ? ' is-invalid' : '' ?>"
                            id="post-category" name="category_id"
                            <?= $categoryError !== null ? 'aria-invalid="true" aria-describedby="post-category-error"' : 'aria-describedby="post-category-hint"' ?>
                        >
                            <option value=""><?= e(t('form.category_none')) ?></option>
                            <?php foreach ($categories as $categoryOption): ?>
                                <option value="<?= (int) $categoryOption['id'] ?>"<?= $selectedCategory === (string) (int) $categoryOption['id'] ? ' selected' : '' ?>><?= e($categoryOption['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($categoryError !== null): ?>
                            <p class="form-error" id="post-category-error"><?= e($categoryError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-category-hint"><?= e(t('form.category_hint')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="panel">
                <header class="panel-head">
                    <h2 class="panel-title"><?= e(t('form.publication')) ?></h2>
                </header>
                <div class="panel-body">
                    <fieldset class="status-options">
                        <legend class="sr-only"><?= e(t('form.status_legend')) ?></legend>
                        <label class="status-option">
                            <input type="radio" name="published" value="0" <?= $input['published'] !== '1' ? 'checked' : '' ?>>
                            <span class="status-option-body">
                                <span class="badge badge-draft"><?= e(t('status.draft')) ?></span>
                                <span class="status-option-desc"><?= e(t('form.status_draft_desc')) ?></span>
                            </span>
                        </label>
                        <label class="status-option">
                            <input type="radio" name="published" value="1" <?= $input['published'] === '1' ? 'checked' : '' ?>>
                            <span class="status-option-body">
                                <span class="badge badge-published"><?= e(t('status.published')) ?></span>
                                <span class="status-option-desc"><?= e(t('form.status_published_desc')) ?></span>
                            </span>
                        </label>
                    </fieldset>
                    <?php if ($statusError !== null): ?>
                        <p class="form-error"><?= e($statusError) ?></p>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-block"><?= e($isEdit ? t('form.save_changes') : t('form.create_post')) ?></button>
                        <a class="btn btn-secondary btn-block" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('common.cancel')) ?></a>
                    </div>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="panel">
                    <header class="panel-head">
                        <h2 class="panel-title"><?= e(t('form.post_data')) ?></h2>
                    </header>
                    <div class="panel-body">
                        <dl class="detail-list detail-list--compact">
                            <div><dt><?= e(t('form.created_at')) ?></dt><dd><?= e(format_date((string) $post['created_at'])) ?></dd></div>
                            <div><dt><?= e(t('form.changed_at')) ?></dt><dd><?= e(format_date((string) $post['updated_at'])) ?></dd></div>
                            <div><dt><?= e(t('form.post_id')) ?></dt><dd><?= (int) $post['id'] ?></dd></div>
                        </dl>
                        <?php if ((int) $post['published'] === 1): ?>
                            <a class="btn btn-secondary btn-sm btn-block" href="<?= e(post_url($post)) ?>" target="_blank" rel="noopener">
                                <?= svg_icon('eye', 16) ?><?= e(t('form.view_post')) ?>
                            </a>
                        <?php endif; ?>
                        <a class="link-action link-action--danger editor-delete-link" href="<?= e(url('administrator/posts/delete.php?id=' . (int) $post['id'])) ?>">
                            <?= svg_icon('trash', 15) ?><?= e(t('form.delete_post')) ?>
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</form>
