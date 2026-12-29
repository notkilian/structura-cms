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
$titleError = $fieldErrors['title'] ?? null;
$slugError = $fieldErrors['slug'] ?? null;
$contentError = $fieldErrors['content'] ?? null;
$statusError = $fieldErrors['published'] ?? null;
?>
<form class="post-form" method="post" action="<?= e($formAction) ?>" novalidate<?= $isEdit ? '' : ' data-slug-autofill' ?>>
    <?= csrf_field() ?>
    <div class="editor-layout">
        <div class="editor-main">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title">Bitte prüfen Sie Ihre Eingaben:</p>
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
                        <label for="post-title">Titel <span class="req" aria-hidden="true">*</span></label>
                        <input
                            class="form-control<?= $titleError !== null ? ' is-invalid' : '' ?>"
                            type="text" id="post-title" name="title"
                            value="<?= e($input['title']) ?>"
                            maxlength="<?= POST_TITLE_MAX ?>" required autocomplete="off"
                            <?= $titleError !== null ? 'aria-invalid="true" aria-describedby="post-title-error"' : 'aria-describedby="post-title-hint"' ?>
                        >
                        <?php if ($titleError !== null): ?>
                            <p class="form-error" id="post-title-error"><?= e($titleError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-title-hint">Pflichtfeld, höchstens <?= POST_TITLE_MAX ?> Zeichen.</p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="post-slug">Slug</label>
                        <div class="input-group<?= $slugError !== null ? ' is-invalid' : '' ?>">
                            <span class="input-prefix"><?= e(url('beitrag/')) ?></span>
                            <input
                                class="form-control" type="text" id="post-slug" name="slug"
                                value="<?= e($input['slug']) ?>"
                                maxlength="<?= POST_SLUG_MAX ?>" autocomplete="off" spellcheck="false"
                                placeholder="wird aus dem Titel erzeugt"
                                <?= $slugError !== null ? 'aria-invalid="true" aria-describedby="post-slug-error"' : 'aria-describedby="post-slug-hint"' ?>
                            >
                        </div>
                        <?php if ($slugError !== null): ?>
                            <p class="form-error" id="post-slug-error"><?= e($slugError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-slug-hint">URL-Kennung des Beitrags. Leer lassen, um sie aus dem Titel zu erzeugen. Erlaubt sind Kleinbuchstaben, Zahlen und Bindestriche.</p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group form-group--last">
                        <label for="post-content">Inhalt</label>
                        <textarea
                            class="form-control textarea-content<?= $contentError !== null ? ' is-invalid' : '' ?>"
                            id="post-content" name="content" rows="18" spellcheck="true"
                            <?= $contentError !== null ? 'aria-invalid="true" aria-describedby="post-content-error"' : 'aria-describedby="post-content-hint"' ?>
                        ><?= e($input['content']) ?></textarea>
                        <?php if ($contentError !== null): ?>
                            <p class="form-error" id="post-content-error"><?= e($contentError) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="post-content-hint">Reiner Text: HTML wird nicht ausgeführt. Eine Leerzeile trennt Absätze.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="editor-side">
            <section class="panel">
                <header class="panel-head">
                    <h2 class="panel-title">Veröffentlichung</h2>
                </header>
                <div class="panel-body">
                    <fieldset class="status-options">
                        <legend class="sr-only">Status</legend>
                        <label class="status-option">
                            <input type="radio" name="published" value="0" <?= $input['published'] !== '1' ? 'checked' : '' ?>>
                            <span class="status-option-body">
                                <span class="badge badge-draft">Entwurf</span>
                                <span class="status-option-desc">Nur im Administrationsbereich sichtbar.</span>
                            </span>
                        </label>
                        <label class="status-option">
                            <input type="radio" name="published" value="1" <?= $input['published'] === '1' ? 'checked' : '' ?>>
                            <span class="status-option-body">
                                <span class="badge badge-published">Veröffentlicht</span>
                                <span class="status-option-desc">Öffentlich auf der Website sichtbar.</span>
                            </span>
                        </label>
                    </fieldset>
                    <?php if ($statusError !== null): ?>
                        <p class="form-error"><?= e($statusError) ?></p>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-block"><?= $isEdit ? 'Änderungen speichern' : 'Beitrag erstellen' ?></button>
                        <a class="btn btn-secondary btn-block" href="<?= e(url('administrator/posts/')) ?>">Abbrechen</a>
                    </div>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="panel">
                    <header class="panel-head">
                        <h2 class="panel-title">Beitragsdaten</h2>
                    </header>
                    <div class="panel-body">
                        <dl class="detail-list detail-list--compact">
                            <div><dt>Erstellt am</dt><dd><?= e(format_date((string) $post['created_at'])) ?></dd></div>
                            <div><dt>Geändert am</dt><dd><?= e(format_date((string) $post['updated_at'])) ?></dd></div>
                            <div><dt>Beitrags-ID</dt><dd><?= (int) $post['id'] ?></dd></div>
                        </dl>
                        <?php if ((int) $post['published'] === 1): ?>
                            <a class="btn btn-secondary btn-sm btn-block" href="<?= e(post_url($post)) ?>" target="_blank" rel="noopener">
                                <?= svg_icon('eye', 16) ?>Beitrag ansehen
                            </a>
                        <?php endif; ?>
                        <a class="link-action link-action--danger editor-delete-link" href="<?= e(url('administrator/posts/delete.php?id=' . (int) $post['id'])) ?>">
                            <?= svg_icon('trash', 15) ?>Beitrag löschen
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</form>
