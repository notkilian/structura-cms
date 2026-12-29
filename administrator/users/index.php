<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';
require_admin_user();

$currentUser = current_user();
$schemaReady = users_ensure_role_column();
$users = users_all();

$pageTitle = t('users.title');
$topbarTitle = t('users.title');
$activeNav = 'users';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('users.title')) ?></h1>
        <p class="page-lead"><?= e(t('users.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('administrator/users/create.php')) ?>">
            <?= svg_icon('plus', 16) ?><?= e(t('users.new_user')) ?>
        </a>
    </div>
</div>

<?php if (!$schemaReady): ?>
    <div class="flash-stack">
        <div class="alert alert-error" role="alert">
            <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
            <p class="alert-text"><?= e(t('users.error_schema')) ?></p>
        </div>
    </div>
<?php endif; ?>

<section class="panel" aria-labelledby="users-title">
    <header class="panel-head">
        <h2 class="panel-title" id="users-title"><?= e(t('users.accounts_title')) ?></h2>
        <span class="panel-count"><?= e(t_plural('users.count', count($users))) ?></span>
    </header>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(t('users.col_username')) ?></th>
                    <th><?= e(t('users.col_access')) ?></th>
                    <th><?= e(t('users.col_created')) ?></th>
                    <th class="col-actions"><span class="sr-only"><?= e(t('table.actions')) ?></span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="cell-title">
                            <span class="post-title-link post-title-link--static"><?= e($user['username']) ?></span>
                            <?php if ((int) $user['id'] === (int) $currentUser['id']): ?>
                                <span class="cell-sub"><?= e(t('users.current')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $user['role'] === 'admin' ? 'badge-role-admin' : 'badge-role-editor' ?>"><?= e(user_role_label($user['role'])) ?></span>
                        </td>
                        <td class="cell-muted"><?= e(format_date($user['created_at'])) ?></td>
                        <td class="col-actions">
                            <div class="row-actions">
                                <a class="link-action" href="<?= e(url('administrator/users/edit.php?id=' . (int) $user['id'])) ?>">
                                    <?= svg_icon('edit', 14) ?><?= e(t('common.edit')) ?>
                                </a>
                                <?php if ((int) $user['id'] !== (int) $currentUser['id']): ?>
                                    <a class="link-action link-action--danger" href="<?= e(url('administrator/users/delete.php?id=' . (int) $user['id'])) ?>">
                                        <?= svg_icon('trash', 14) ?><?= e(t('posts.action_delete')) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-note">
        <?= svg_icon('info', 16) ?>
        <p><?= e(t('users.note')) ?></p>
    </div>
</section>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
