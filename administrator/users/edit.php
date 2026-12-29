<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_user_id'));
    redirect('administrator/users/');
}

$target = users_find($id);
if ($target === null) {
    flash('error', t('flash.user_not_found'));
    redirect('administrator/users/');
}

$currentUser = current_user();
$isSelf = (int) $id === (int) $currentUser['id'];
$input = [
    'username' => $target['username'],
    'role' => $target['role'],
];
$fieldErrors = [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'username' => trim(post_string('username')),
        'role' => post_string('role', $target['role']),
    ];
    $newPassword = post_string('new_password');
    $confirmPassword = post_string('new_password_confirm');
    $passwordToSet = null;

    $usernameError = users_validate_username($input['username']);
    if ($usernameError !== null) {
        $fieldErrors['username'] = $usernameError;
    } elseif (users_username_exists($input['username'], (int) $id)) {
        $fieldErrors['username'] = t('users.error_username_taken');
    }

    if (!users_valid_role($input['role'])) {
        $fieldErrors['role'] = t('users.error_role_invalid');
    } elseif ($isSelf && $input['role'] !== $target['role']) {
        $fieldErrors['role'] = t('users.error_own_role');
    } elseif ($target['role'] === USER_ROLE_ADMIN && $input['role'] !== USER_ROLE_ADMIN && users_count_admins() <= 1) {
        $fieldErrors['role'] = t('users.error_last_admin');
    }

    if ($isSelf) {
        if ($newPassword !== '' || $confirmPassword !== '') {
            $fieldErrors['new_password'] = t('users.error_self_password');
        }
    } elseif ($newPassword !== '' || $confirmPassword !== '') {
        $passwordError = users_validate_password($newPassword);
        if ($passwordError !== null) {
            $fieldErrors['new_password'] = $passwordError;
        } else {
            $confirmError = users_validate_password_confirm($newPassword, $confirmPassword);
            if ($confirmError !== null) {
                $fieldErrors['new_password_confirm'] = $confirmError;
            } else {
                $passwordToSet = $newPassword;
            }
        }
    }

    if ($fieldErrors === []) {
        try {
            users_update((int) $id, $input['username'], $input['role'], $passwordToSet);

            if ($isSelf) {
                $_SESSION['username'] = $input['username'];
                current_user(true);
            }

            flash('success', t('flash.user_updated', ['username' => $input['username']]));
            redirect('administrator/users/');
        } catch (PDOException $exception) {
            if (!is_unique_violation($exception)) {
                throw $exception;
            }
            $fieldErrors['username'] = t('users.error_username_taken');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }

    if ($fieldErrors !== []) {
        $errors = array_values($fieldErrors);
    }
    http_response_code(422);
}

$roles = users_roles();
$formAction = url('administrator/users/edit.php?id=' . (int) $id);

$pageTitle = t('users.edit_title');
$topbarTitle = t('users.edit_title');
$activeNav = 'users';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('users.edit_title')) ?></h1>
        <p class="page-lead"><?= e(t('users.edit_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/users/')) ?>"><?= e(t('users.back_overview')) ?></a>
    </div>
</div>

<div class="two-col">
    <section class="panel" aria-labelledby="edit-user-title">
        <header class="panel-head">
            <h2 class="panel-title" id="edit-user-title"><?= e(quote_text((string) $target['username'])) ?></h2>
        </header>
        <div class="panel-body">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title"><?= e(t('users.error_save_title')) ?></p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e($formAction) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <div class="form-group">
                    <label for="user-username"><?= e(t('users.field_username')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['username']) ? ' is-invalid' : '' ?>" type="text"
                           id="user-username" name="username" value="<?= e($input['username']) ?>" maxlength="50" required
                           autocomplete="off" autocapitalize="none" spellcheck="false"
                           <?= isset($fieldErrors['username']) ? 'aria-invalid="true" aria-describedby="user-username-error"' : 'aria-describedby="user-username-hint"' ?>>
                    <?php if (isset($fieldErrors['username'])): ?>
                        <p class="form-error" id="user-username-error"><?= e($fieldErrors['username']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="user-username-hint"><?= e(t('install.username_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="user-role"><?= e(t('users.field_role')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <?php if ($isSelf): ?>
                        <input type="hidden" name="role" value="<?= e($input['role']) ?>">
                    <?php endif; ?>
                    <select class="form-control<?= isset($fieldErrors['role']) ? ' is-invalid' : '' ?>" id="user-role" name="role"<?= $isSelf ? ' disabled' : '' ?> required
                            <?= isset($fieldErrors['role']) ? 'aria-invalid="true" aria-describedby="user-role-error"' : 'aria-describedby="user-role-hint"' ?>>
                        <?php foreach ($roles as $roleKey => $roleLabel): ?>
                            <option value="<?= e($roleKey) ?>"<?= $input['role'] === $roleKey ? ' selected' : '' ?>><?= e($roleLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($fieldErrors['role'])): ?>
                        <p class="form-error" id="user-role-error"><?= e($fieldErrors['role']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="user-role-hint"><?= e($isSelf ? t('users.own_role_hint') : t('users.role_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($isSelf): ?>
                    <p class="form-hint"><?= e(t('users.self_password_hint')) ?></p>
                <?php else: ?>
                    <div class="form-group">
                        <label for="user-new-password"><?= e(t('users.field_password_optional')) ?></label>
                        <input class="form-control<?= isset($fieldErrors['new_password']) ? ' is-invalid' : '' ?>" type="password"
                               id="user-new-password" name="new_password" autocomplete="new-password"
                               <?= isset($fieldErrors['new_password']) ? 'aria-invalid="true" aria-describedby="user-new-password-error"' : 'aria-describedby="user-new-password-hint"' ?>>
                        <?php if (isset($fieldErrors['new_password'])): ?>
                            <p class="form-error" id="user-new-password-error"><?= e($fieldErrors['new_password']) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="user-new-password-hint"><?= e(t('users.field_password_optional_hint')) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="user-new-password-confirm"><?= e(t('users.field_password_confirm_optional')) ?></label>
                        <input class="form-control<?= isset($fieldErrors['new_password_confirm']) ? ' is-invalid' : '' ?>" type="password"
                               id="user-new-password-confirm" name="new_password_confirm" autocomplete="new-password"
                               <?= isset($fieldErrors['new_password_confirm']) ? 'aria-invalid="true" aria-describedby="user-new-password-confirm-error"' : '' ?>>
                        <?php if (isset($fieldErrors['new_password_confirm'])): ?>
                            <p class="form-error" id="user-new-password-confirm-error"><?= e($fieldErrors['new_password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= e(t('users.save_submit')) ?></button>
            </form>
        </div>
    </section>

    <section class="panel panel--violet" aria-labelledby="edit-user-info-title">
        <header class="panel-head">
            <h2 class="panel-title" id="edit-user-info-title"><?= svg_icon('users', 17) ?><?= e(t('users.field_role')) ?></h2>
        </header>
        <div class="panel-body">
            <p class="panel-hint"><?= e(t('users.role_hint')) ?></p>
        </div>
    </section>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
