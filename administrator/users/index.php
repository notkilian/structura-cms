<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$admin = current_admin();
$fieldErrors = [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $currentPassword = post_string('current_password');
    $newPassword = post_string('new_password');
    $confirmPassword = post_string('new_password_confirm');

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $admin['id']]);
    $hash = (string) $stmt->fetchColumn();

    if ($currentPassword === '') {
        $fieldErrors['current_password'] = 'Bitte geben Sie Ihr aktuelles Passwort ein.';
    } elseif (!password_verify($currentPassword, $hash)) {
        $fieldErrors['current_password'] = 'Das aktuelle Passwort ist nicht korrekt.';
    }

    if (mb_strlen($newPassword, 'UTF-8') < 8) {
        $fieldErrors['new_password'] = 'Das neue Passwort muss mindestens 8 Zeichen lang sein.';
    } elseif (strlen($newPassword) > 72) {
        $fieldErrors['new_password'] = 'Das neue Passwort darf höchstens 72 Zeichen lang sein.';
    }

    if ($confirmPassword === '') {
        $fieldErrors['new_password_confirm'] = 'Bitte wiederholen Sie das neue Passwort.';
    } elseif ($confirmPassword !== $newPassword) {
        $fieldErrors['new_password_confirm'] = 'Die Passwortwiederholung stimmt nicht mit dem neuen Passwort überein.';
    }

    if ($fieldErrors === []) {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([$newHash, (int) $admin['id']]);

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        flash('success', 'Das Passwort wurde geändert.');
        redirect('administrator/users/');
    }

    $errors = array_values($fieldErrors);
    http_response_code(422);
}

$users = db()->query('SELECT id, username, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'Benutzer';
$topbarTitle = 'Benutzer';
$activeNav = 'users';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Benutzer</h1>
        <p class="page-lead">Konten mit Zugriff auf die Administration.</p>
    </div>
</div>

<div class="two-col">
    <section class="panel" aria-labelledby="users-title">
        <header class="panel-head">
            <h2 class="panel-title" id="users-title">Administratorkonten</h2>
            <span class="panel-count"><?= count($users) === 1 ? '1 Konto' : count($users) . ' Konten' ?></span>
        </header>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Benutzername</th>
                        <th>Zugriff</th>
                        <th>Erstellt am</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="cell-title">
                                <span class="post-title-link post-title-link--static"><?= e($user['username']) ?></span>
                                <?php if ((int) $user['id'] === (int) $admin['id']): ?>
                                    <span class="cell-sub">Aktuell angemeldet</span>
                                <?php endif; ?>
                            </td>
                            <td>Administrator</td>
                            <td class="cell-muted"><?= e(format_date((string) $user['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="panel-note">
            <?= svg_icon('info', 16) ?>
            <p>Diese Version arbeitet mit einem einzelnen Administratorkonto. Weitere Benutzer und Rollen sind für eine spätere Version vorgesehen.</p>
        </div>
    </section>

    <section class="panel panel--violet" aria-labelledby="password-title">
        <header class="panel-head">
            <h2 class="panel-title" id="password-title"><?= svg_icon('key', 17) ?>Passwort ändern</h2>
        </header>
        <div class="panel-body">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title">Das Passwort wurde nicht geändert:</p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('administrator/users/')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="current-password">Aktuelles Passwort</label>
                    <input class="form-control<?= isset($fieldErrors['current_password']) ? ' is-invalid' : '' ?>" type="password"
                           id="current-password" name="current_password" autocomplete="current-password" required
                           <?= isset($fieldErrors['current_password']) ? 'aria-invalid="true" aria-describedby="current-password-error"' : '' ?>>
                    <?php if (isset($fieldErrors['current_password'])): ?>
                        <p class="form-error" id="current-password-error"><?= e($fieldErrors['current_password']) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="new-password">Neues Passwort</label>
                    <input class="form-control<?= isset($fieldErrors['new_password']) ? ' is-invalid' : '' ?>" type="password"
                           id="new-password" name="new_password" autocomplete="new-password" required
                           <?= isset($fieldErrors['new_password']) ? 'aria-invalid="true" aria-describedby="new-password-error"' : 'aria-describedby="new-password-hint"' ?>>
                    <?php if (isset($fieldErrors['new_password'])): ?>
                        <p class="form-error" id="new-password-error"><?= e($fieldErrors['new_password']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="new-password-hint">Mindestens 8 Zeichen.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="new-password-confirm">Neues Passwort wiederholen</label>
                    <input class="form-control<?= isset($fieldErrors['new_password_confirm']) ? ' is-invalid' : '' ?>" type="password"
                           id="new-password-confirm" name="new_password_confirm" autocomplete="new-password" required
                           <?= isset($fieldErrors['new_password_confirm']) ? 'aria-invalid="true" aria-describedby="new-password-confirm-error"' : '' ?>>
                    <?php if (isset($fieldErrors['new_password_confirm'])): ?>
                        <p class="form-error" id="new-password-confirm-error"><?= e($fieldErrors['new_password_confirm']) ?></p>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary">Passwort ändern</button>
            </form>
        </div>
    </section>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
