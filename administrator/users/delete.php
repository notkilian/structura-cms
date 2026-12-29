<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$rawId = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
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
if ((int) $id === (int) $currentUser['id']) {
    flash('error', t('users.error_delete_self'));
    redirect('administrator/users/');
}
if ($target['role'] === USER_ROLE_ADMIN && users_count_admins() <= 1) {
    flash('error', t('users.error_last_admin'));
    redirect('administrator/users/');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    users_delete((int) $id);
    flash('success', t('flash.user_deleted', ['username' => $target['username']]));
    redirect('administrator/users/');
}

$pageTitle = t('users.delete_title');
$topbarTitle = t('users.delete_title');
$activeNav = 'users';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('users.delete_title')) ?></h1>
        <p class="page-lead"><?= e(t('users.delete_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/users/')) ?>"><?= e(t('users.back_overview')) ?></a>
    </div>
</div>

<section class="panel confirm-panel" aria-labelledby="confirm-title">
    <div class="panel-body">
        <h2 class="confirm-title" id="confirm-title"><?= e(t('users.delete_confirm_title')) ?></h2>
        <p class="confirm-lead"><?= e(t('users.delete_confirm_lead')) ?></p>

        <div class="confirm-post">
            <p class="confirm-post-title"><?= e($target['username']) ?></p>
            <p class="confirm-post-meta">
                <span class="badge <?= $target['role'] === 'admin' ? 'badge-role-admin' : 'badge-role-editor' ?>"><?= e(user_role_label($target['role'])) ?></span>
                <span class="cell-muted"><?= e(format_date($target['created_at'])) ?></span>
            </p>
        </div>

        <div class="alert alert-warning">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('users.delete_warning')) ?></p>
        </div>

        <form class="confirm-actions" method="post" action="<?= e(url('administrator/users/delete.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
            <button type="submit" class="btn btn-danger"><?= svg_icon('trash', 16) ?><?= e(t('users.delete_submit')) ?></button>
            <a class="btn btn-secondary" href="<?= e(url('administrator/users/')) ?>"><?= e(t('common.cancel')) ?></a>
        </form>
    </div>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
