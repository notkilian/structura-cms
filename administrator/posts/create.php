<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$categories = categories_all();
$input = ['title' => '', 'slug' => '', 'content' => '', 'published' => '0', 'category_id' => ''];
$errors = [];
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'title' => post_string('title'),
        'slug' => post_string('slug'),
        'content' => post_string('content'),
        'published' => post_string('published', '0'),
        'category_id' => post_string('category_id'),
    ];

    $result = post_validate_input($input, null);

    if ($result['errors'] === []) {
        try {
            $newId = post_create($result['data']);
            $quotedTitle = quote_text($result['data']['title']);
            if ((int) $result['data']['published'] === 1) {
                flash('success', t('flash.post_created_published', ['title' => $quotedTitle]));
            } else {
                flash('success', t('flash.post_created_draft', ['title' => $quotedTitle]));
            }
            redirect('administrator/posts/edit.php?id=' . $newId);
        } catch (PDOException $exception) {
            if (!is_unique_violation($exception)) {
                throw $exception;
            }
            $message = t('validation.slug_taken_choose', ['slug' => $result['data']['slug']]);
            $result['errors'][] = $message;
            $result['fieldErrors']['slug'] = $message;
        }
    }

    $errors = $result['errors'];
    $fieldErrors = $result['fieldErrors'];
    http_response_code(422);
}

$post = null;
$formAction = url('administrator/posts/create.php');

$pageTitle = t('posts.new_title');
$topbarTitle = t('posts.topbar_new');
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('posts.new_title')) ?></h1>
        <p class="page-lead"><?= e(t('posts.new_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('posts.back_overview')) ?></a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/post_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
