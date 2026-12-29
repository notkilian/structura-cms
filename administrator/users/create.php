<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$input = [
    'username' => '',
    'role' => USER_ROLE_EDITOR,
];
$fieldErrors = [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'username' => trim(post_string('username')),
        'role' => post_string('role', USER_ROLE_EDITOR),
    ];
    $password = post_string('password');
    $passwordConfirm = post_string('password_confirm');

    $usernameError = users_validate_username($input['username']);
    if ($usernameError !== null) {
        $fieldErrors['username'] = $usernameError;
    } elseif (users_username_exists($input['username'])) {
        $fieldErrors['username'] = t('users.error_username_taken');
    }

    if (!users_valid_role($input['role'])) {
        $fieldErrors['role'] = t('users.error_role_invalid');
    }

    $passwordError = users_validate_password($password);
    if ($passwordError !== null) {
        $fieldErrors['password'] = $passwordError;
    } else {
        $confirmError = users_validate_password_confirm($password, $passwordConfirm);
        if ($confirmError !== null) {
            $fieldErrors['password_confirm'] = $confirmError;
        }
    }

    if ($fieldErrors === []) {
        try {
            users_create($input['username'], $password, $input['role']);
            flash('success', t('flash.user_created', ['username' => $input['username']]));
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

$pageTitle = t('users.create_title');
$topbarTitle = t('users.create_title');
$activeNav = 'users';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('users.create_title')) ?></h1>
        <p class="page-lead"><?= e(t('users.create_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/users/')) ?>"><?= e(t('users.back_overview')) ?></a>
    </div>
</div>

<div class="two-col">
    <section class="panel" aria-labelledby="create-user-title">
        <header class="panel-head">
            <h2 class="panel-title" id="create-user-title"><?= e(t('users.new_user')) ?></h2>
        </header>
        <div class="panel-body">
            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                    <div class="alert-body">
                        <p class="alert-title"><?= e(t('users.error_create_title')) ?></p>
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('administrator/users/create.php')) ?>" novalidate>
                <?= csrf_field() ?>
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
                    <select class="form-control<?= isset($fieldErrors['role']) ? ' is-invalid' : '' ?>" id="user-role" name="role" required
                            <?= isset($fieldErrors['role']) ? 'aria-invalid="true" aria-describedby="user-role-error"' : 'aria-describedby="user-role-hint"' ?>>
                        <?php foreach ($roles as $roleKey => $roleLabel): ?>
                            <option value="<?= e($roleKey) ?>"<?= $input['role'] === $roleKey ? ' selected' : '' ?>><?= e($roleLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($fieldErrors['role'])): ?>
                        <p class="form-error" id="user-role-error"><?= e($fieldErrors['role']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="user-role-hint"><?= e(t('users.role_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-row">
                    <div class="form-group form-group--grow">
                        <label for="user-password"><?= e(t('users.field_password')) ?> <span class="req" aria-hidden="true">*</span></label>
                        <input class="form-control<?= isset($fieldErrors['password']) ? ' is-invalid' : '' ?>" type="password"
                               id="user-password" name="password" autocomplete="new-password" required
                               <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="user-password-error"' : 'aria-describedby="user-password-hint"' ?>>
                        <?php if (isset($fieldErrors['password'])): ?>
                            <p class="form-error" id="user-password-error"><?= e($fieldErrors['password']) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="user-password-hint"><?= e(t('users.password_hint')) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group form-group--grow">
                        <label for="user-password-confirm"><?= e(t('users.field_password_confirm')) ?> <span class="req" aria-hidden="true">*</span></label>
                        <input class="form-control<?= isset($fieldErrors['password_confirm']) ? ' is-invalid' : '' ?>" type="password"
                               id="user-password-confirm" name="password_confirm" autocomplete="new-password" required
                               <?= isset($fieldErrors['password_confirm']) ? 'aria-invalid="true" aria-describedby="user-password-confirm-error"' : '' ?>>
                        <?php if (isset($fieldErrors['password_confirm'])): ?>
                            <p class="form-error" id="user-password-confirm-error"><?= e($fieldErrors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?= svg_icon('plus', 16) ?><?= e(t('users.create_submit')) ?></button>
            </form>
        </div>
    </section>

    <section class="panel panel--violet" aria-labelledby="create-user-info-title">
        <header class="panel-head">
            <h2 class="panel-title" id="create-user-info-title"><?= svg_icon('users', 17) ?><?= e(t('users.field_role')) ?></h2>
        </header>
        <div class="panel-body">
            <p class="panel-hint"><?= e(t('users.role_hint')) ?></p>
        </div>
    </section>
</div>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
